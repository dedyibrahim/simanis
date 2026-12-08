import datetime
import http.client
import importlib.util
import importlib.machinery
import json
from pathlib import Path
import threading
import unittest
from unittest.mock import patch

BASE = Path(__file__).resolve().parent

def load(name, filename):
    loader = importlib.machinery.SourceFileLoader(name, str(BASE/filename))
    spec = importlib.util.spec_from_loader(name, loader)
    module = importlib.util.module_from_spec(spec)
    loader.exec_module(module)
    return module

auth = load('service_auth', 'simanis-service-auth')
server = load('service_server', 'server.py')

class AuthorizationTests(unittest.TestCase):
    def check(self, role='Admin', name='token-auth', abilities=None, expiry=None, exists=True):
        row = {'role':role,'name':name,'abilities':json.dumps(abilities if abilities is not None else ['*']),'expires_at':expiry}
        def query(sql):
            if 'information_schema' in sql:
                return '1'
            self.assertIn("p.id=1 AND p.token='"+'a'*64+"'",sql)
            self.assertIn(r"App\\Models\\User",sql)
            return json.dumps(row) if exists else ''
        return auth.authorize('1','a'*64,query)

    def test_full_admin_login_only(self):
        for role in ['Admin','Super Admin','SuperAdmin']:
            self.assertEqual(200,self.check(role=role))
        for role in ['Asisten','Arsip','',None]:
            self.assertEqual(403,self.check(role=role))
        self.assertEqual(403,self.check(name='word-draft',abilities=['*']))
        self.assertEqual(403,self.check(abilities=['word:read']))
        self.assertEqual(401,self.check(exists=False))

    def test_revoked_and_expired_tokens_cannot_recover_php(self):
        self.assertEqual(401,self.check(expiry='2020-01-01 00:00:00'))
        self.assertEqual(200,self.check(expiry='2099-01-01 00:00:00'))

    def test_malformed_identifier_and_hash_never_reach_mysql(self):
        for identifier,digest in [('1 OR 1=1','a'*64),('1','x'*64),('1','a'*64+"'"),('0','a'*64)]:
            with patch.object(auth,'mysql',side_effect=AssertionError('must not query')):
                self.assertEqual(401,auth.authorize(identifier,digest,lambda sql:self.fail('Unsafe query')))

class RecoveryHTTPTests(unittest.TestCase):
    def setUp(self):
        self.started=False
        test=self
        class Handler(server.RecoveryHandler):
            def authenticate(self,header):
                return {'Bearer admin':200,'Bearer assistant':403}.get(header,401)
            def control(self,action):
                if action=='start': test.started=True
                return {'running':test.started,'api_ready':test.started,'status':'running' if test.started else 'exited'}
        Handler.hits.clear()
        self.http=server.RecoveryServer(('127.0.0.1',0),Handler)
        self.thread=threading.Thread(target=self.http.serve_forever,daemon=True)
        self.thread.start()
    def tearDown(self):
        self.http.shutdown();self.http.server_close();self.thread.join()
    def request(self,path=server.BASE,method='GET',headers=None,body=None):
        connection=http.client.HTTPConnection('127.0.0.1',self.http.server_port,timeout=3)
        connection.request(method,path,body=body,headers=headers or {})
        response=connection.getresponse();status=response.status;data=json.loads(response.read());connection.close()
        return status,data
    def test_recovery_works_while_backend_is_down(self):
        headers={'Authorization':'Bearer admin'}
        status,data=self.request(headers=headers)
        self.assertEqual(200,status);self.assertFalse(data['data']['running'])
        status,data=self.request(server.BASE+'/start','POST',headers)
        self.assertEqual(200,status);self.assertTrue(data['data']['running'])
    def test_no_anonymous_cookie_or_assistant_access(self):
        for headers,expected in [({},401),({'Cookie':'simanis_session=admin'},401),({'Authorization':'Bearer assistant'},403)]:
            status,_=self.request(server.BASE+'/start','POST',headers)
            self.assertEqual(expected,status);self.assertFalse(self.started)
    def test_no_other_action_container_or_cross_origin_start(self):
        headers={'Authorization':'Bearer admin'}
        for path in [server.BASE+'/stop',server.BASE+'/restart','/service-control/minio/start',server.BASE+'?container=minio']:
            self.assertEqual(404,self.request(path,'POST',headers)[0])
        self.assertEqual(403,self.request(server.BASE+'/start','POST',dict(headers,Origin='http://untrusted.example'))[0])
        self.assertEqual(400,self.request(server.BASE+'/start','POST',headers,'{}')[0])
        self.assertFalse(self.started)
    def test_auth_failure_never_runs_command(self):
        with patch.object(self.http.RequestHandlerClass,'authenticate',side_effect=RuntimeError()):
            self.assertEqual(503,self.request(headers={'Authorization':'Bearer admin'})[0])
            self.assertFalse(self.started)

if __name__=='__main__': unittest.main()
