#!/usr/bin/env python3
"""Loopback-only PHP recovery API, independent of Laravel/PHP/Docker runtime."""
import collections
import hashlib
import http.server
import json
import logging
import re
import socketserver
import subprocess
import threading
import time

LOG = logging.getLogger('simanis-service-control')
HELPER = '/usr/local/sbin/simanis-php-fpm-control'
AUTH = '/usr/local/sbin/simanis-service-auth'
BASE = '/service-control/php-fpm'
ORIGINS = {'http://192.168.0.10','http://192.168.0.11','http://192.168.0.12','http://simanis.ddns.net'}

class RecoveryHandler(http.server.BaseHTTPRequestHandler):
    server_version = 'SIMANIS'
    sys_version = ''
    hits = collections.defaultdict(collections.deque)
    guard = threading.Lock()

    def log_message(self, *args):
        pass

    def reply(self, status, payload):
        body = json.dumps(payload).encode()
        self.send_response(status)
        self.send_header('Content-Type','application/json; charset=utf-8')
        self.send_header('Cache-Control','no-store')
        self.send_header('X-Content-Type-Options','nosniff')
        self.send_header('Content-Length',str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def authenticate(self, header):
        match = re.fullmatch(r'Bearer ([1-9][0-9]{0,19})\|([A-Za-z0-9]{20,128})', header or '')
        if not match:
            return 401
        identifier, secret = match.groups()
        digest = hashlib.sha256(secret.encode()).hexdigest()
        result = subprocess.run(['/usr/bin/sudo','-n',AUTH], input=(identifier+'|'+digest+'\n').encode(), stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=12)
        if result.returncode:
            return 503
        return int(json.loads(result.stdout).get('status',503))

    def control(self, action):
        result = subprocess.run(['/usr/bin/sudo','-n',HELPER,action], stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=25)
        if result.returncode:
            raise RuntimeError('control failed')
        return json.loads(result.stdout)

    def allowed_rate(self):
        now = time.monotonic()
        key = self.client_address[0]
        with self.guard:
            queue = self.hits[key]
            while queue and queue[0] < now-60:
                queue.popleft()
            if len(queue) >= 120:
                return False
            queue.append(now)
        return True

    def handle_request(self, action):
        if (action == 'status' and self.path != BASE) or (action == 'start' and self.path != BASE+'/start'):
            return self.reply(404, {'message':'Endpoint tidak ditemukan.'})
        if not self.allowed_rate():
            return self.reply(429, {'message':'Terlalu banyak permintaan. Tunggu sebentar.'})
        if self.headers.get('Origin') and self.headers['Origin'] not in ORIGINS:
            return self.reply(403, {'message':'Asal permintaan tidak diizinkan.'})
        if self.headers.get('Transfer-Encoding') or self.headers.get('Content-Length','0') != '0':
            return self.reply(400, {'message':'Permintaan tidak memerlukan data tambahan.'})
        try:
            auth = self.authenticate(self.headers.get('Authorization',''))
            if auth != 200:
                return self.reply(auth, {'message':'Masuk kembali sebagai Admin/Super Admin.' if auth in (401,403) else 'Pemeriksaan akses layanan belum tersedia.'})
            data = self.control(action)
            if action == 'start':
                LOG.info('PHP-FPM start requested; running=%s', data.get('running'))
            return self.reply(200, {'data':data,'message':'Layanan PHP-FPM diaktifkan.' if action=='start' else 'Status layanan PHP-FPM.'})
        except Exception:
            LOG.warning('Recovery request failed')
            return self.reply(503, {'message':'Kontrol PHP-FPM belum tersedia. Hubungi administrator server.'})

    def do_GET(self):
        self.handle_request('status')

    def do_POST(self):
        self.handle_request('start')

class RecoveryServer(socketserver.ThreadingMixIn, http.server.HTTPServer):
    daemon_threads = True
    allow_reuse_address = True

if __name__ == '__main__':
    logging.basicConfig(level=logging.INFO)
    RecoveryServer(('127.0.0.1',8031), RecoveryHandler).serve_forever()
