<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class ArchiveService
{
    public const BOOKS=['notaris'=>['buku_notaris','id_buku_notaris','tgl_akta','penghadap_notaris','tb_dokumen_notaris'],'ppat'=>['buku_ppats','id_buku_ppat','tanggal_akta','penghadap_ppats','tb_dokumen_ppat']];
    public function access(User $actor, bool $manage=false): void
    {
        abort_unless($actor->hasRole(...($manage?['Arsip','Admin','Super Admin']:['Asisten','Arsip','Admin','Super Admin'])),403,$manage?'Penerimaan dan pengelolaan bundel memerlukan role Arsip/Admin.':'Akses arsip tidak diizinkan.');
    }
    public function config(string $kind): array
    {
        abort_unless(isset(self::BOOKS[$kind]),422,'Jenis arsip tidak valid.');return self::BOOKS[$kind];
    }
    public function book(string $kind, string $id, bool $lock=false): object
    {
        [$table,$key]=$this->config($kind);$q=DB::table($table)->where($key,$id);if($lock)$q->lockForUpdate();$row=$q->first();abort_if(!$row,404,'Data akta tidak ditemukan.');return $row;
    }
    public function event(User $actor,string $action,?int $record,?int $bundle,array $data=[]): void
    {
        DB::table('archive_events')->insert(['actor_id'=>$actor->id,'action'=>$action,'record_id'=>$record,'bundle_id'=>$bundle,'data'=>json_encode($data),'created_at'=>now()]);
    }
    public function candidates(string $kind,string $period,string $search='',string $status='')
    {
        [$table,$key,$date]=$this->config($kind);
        $q=DB::table($table.' as b')->leftJoin('users as u','u.id_user','=','b.id_user')->leftJoin('daftar_aktas as a','a.id_akta','=','b.id_akta')
            ->leftJoin('archive_records as r',function($j)use($key,$kind){$j->on('r.book_id','=','b.'.$key)->where('r.kind',$kind);})
            ->leftJoin('archive_bundles as g','g.id','=','r.bundle_id')
            ->whereYear('b.'.$date,substr($period,0,4))->whereMonth('b.'.$date,substr($period,5,2));
        $title=$kind==='notaris'?'b.judul_pekerjaan':'a.nama_akta';
        if($search!=='')$q->where(function($w)use($search,$title){$w->where('b.no_akta','like','%'.$search.'%')->orWhere($title,'like','%'.$search.'%')->orWhere('u.nama_lengkap','like','%'.$search.'%');});
        if($status==='unregistered')$q->whereNull('r.id');elseif($status==='unbundled')$q->where('r.status','received')->whereNull('r.bundle_id');elseif(in_array($status,['pending','received','incomplete'],true))$q->where('r.status',$status);
        return $q->select(['b.'.$key.' as book_id','b.no_akta as number','b.'.$date.' as date','b.id_user as owner_code',$title.' as title','u.nama_lengkap as assistant','r.id as record_id','r.status as archive_status','r.origin','r.note','r.received_at','r.submitted_at','r.bundle_id','g.public_id as bundle_public_id','g.number as bundle_number'])->orderByRaw('CAST(b.no_akta AS UNSIGNED) ASC')->paginate(100);
    }
    public function submit(User $actor,string $kind,array $ids,bool $initial,string $note): array
    {
        $this->access($actor,$initial);
        return DB::transaction(function()use($actor,$kind,$ids,$initial,$note){
            $result=[];
            foreach($ids as $id){
                $book=$this->book($kind,(string)$id,true);
                if(!$initial)abort_unless($actor->hasRole('Admin','Super Admin')||($actor->hasRole('Asisten')&&(string)$book->id_user===(string)$actor->id_user),403,'Hanya Asisten pemilik akta atau Admin yang boleh menyerahkan.');
                $row=DB::table('archive_records')->where('kind',$kind)->where('book_id',$id)->lockForUpdate()->first();
                abort_if($row && ($initial||$row->status==='received'),422,'Akta sudah tercatat atau diterima Arsip.');
                $values=['status'=>$initial?'received':'pending','origin'=>$initial?'initial':'handover','sender_id'=>$actor->id,'receiver_id'=>$initial?$actor->id:null,'submitted_at'=>now(),'received_at'=>$initial?now():null,'note'=>$note,'updated_at'=>now()];
                if($row){DB::table('archive_records')->where('id',$row->id)->update($values);$recordId=$row->id;}
                else $recordId=DB::table('archive_records')->insertGetId(array_merge($values,['kind'=>$kind,'book_id'=>$id,'created_at'=>now()]));
                $this->event($actor,$initial?'initial_inventory':'handover',(int)$recordId,null,['kind'=>$kind,'book_id'=>$id,'note'=>$note]);$result[]=$recordId;
            }return $result;
        });
    }
    public function receive(User $actor,array $ids,string $decision,string $note): void
    {
        $this->access($actor,true);
        DB::transaction(function()use($actor,$ids,$decision,$note){foreach($ids as $id){
            $r=DB::table('archive_records')->where('id',$id)->lockForUpdate()->first();abort_if(!$r,404);abort_unless(in_array($r->status,['pending','incomplete'],true),422,'Hanya pengajuan menunggu/belum lengkap yang dapat diperiksa.');
            DB::table('archive_records')->where('id',$id)->update(['status'=>$decision,'receiver_id'=>$actor->id,'received_at'=>$decision==='received'?now():null,'note'=>$note,'updated_at'=>now()]);
            $this->event($actor,$decision,(int)$id,null,['note'=>$note]);
        }});
    }
    public function cancel(User $actor,int $id): void
    {
        DB::transaction(function()use($actor,$id){$r=DB::table('archive_records')->where('id',$id)->lockForUpdate()->first();abort_if(!$r,404);abort_if($r->status==='received'||$r->bundle_id,422,'Arsip yang sudah diterima tidak dapat dibatalkan sebagai pengajuan.');abort_unless((int)$r->sender_id===(int)$actor->id||$actor->hasRole('Admin','Super Admin'),403);$this->event($actor,'handover_cancelled',$id,null,['kind'=>$r->kind,'book_id'=>$r->book_id]);DB::table('archive_records')->where('id',$id)->delete();});
    }
    public function setSequence(User $actor,string $kind,int $next): void
    {
        abort_unless($actor->hasRole('Admin','Super Admin'),403);$this->config($kind);
        DB::transaction(function()use($actor,$kind,$next){$seq=DB::table('archive_sequences')->where('kind',$kind)->lockForUpdate()->first();$max=(int)DB::table('archive_bundles')->where('kind',$kind)->max('number');abort_if($next<=$max||($seq->initialized&&$next<$seq->next_number),422,'Nomor berikutnya tidak boleh mundur atau melewati nomor yang sudah dipakai.');DB::table('archive_sequences')->where('kind',$kind)->update(['next_number'=>$next,'initialized'=>true,'updated_at'=>now()]);$this->event($actor,'sequence_set',null,null,['kind'=>$kind,'next_number'=>$next]);});
    }
    private function members(string $kind,string $period,array $ids): array
    {
        $rows=DB::table('archive_records')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();abort_unless($rows->count()===count($ids),422,'Pilihan arsip tidak valid.');$numbers=[];
        foreach($rows as $r){abort_unless($r->kind===$kind && $r->status==='received',422,'Hanya arsip diterima dengan jenis sama yang dapat dibundel.');[,,$date]=$this->config($kind);$book=$this->book($kind,$r->book_id,true);abort_unless(substr($book->$date,0,7)===$period,422,'Satu bundel wajib satu bulan dan tahun yang sama.');$numbers[]=(int)$book->no_akta;}
        sort($numbers);abort_unless(count(array_unique($numbers))===count($numbers),422,'Nomor akta ganda ditemukan dalam pilihan. Periksa buku repertorium.');return [$rows,$numbers];
    }
    public function createBundle(User $actor,string $kind,string $period,array $ids,string $location,?int $legacyNumber,bool $allowGaps): object
    {
        $this->access($actor,true);
        return DB::transaction(function()use($actor,$kind,$period,$ids,$location,$legacyNumber,$allowGaps){
            $seq=DB::table('archive_sequences')->where('kind',$kind)->lockForUpdate()->first();abort_unless($seq && $seq->initialized,422,'Admin perlu mengatur nomor punggung berikutnya untuk jenis arsip ini terlebih dahulu.');
            [$rows,$numbers]=$this->members($kind,$period,$ids);
            foreach($rows as $r)abort_if($r->bundle_id,422,'Arsip sudah masuk bundel lain.');
            $gaps=max($numbers)-min($numbers)+1!==count($numbers);abort_if($gaps&&!$allowGaps,422,'Nomor tidak berurutan. Konfirmasi penggunaan daftar nomor sebenarnya sebelum membuat bundel.');
            if($legacyNumber!==null)foreach($rows as $r)abort_unless($r->origin==='initial',422,'Nomor fisik lama hanya untuk arsip awal.');
            $number=$legacyNumber??(int)$seq->next_number;
            abort_if(DB::table('archive_bundles')->where('kind',$kind)->where('number',$number)->exists(),422,'Nomor punggung sudah dipakai untuk jenis arsip ini.');
            $id=DB::table('archive_bundles')->insertGetId(['public_id'=>(string)Str::uuid(),'kind'=>$kind,'number'=>$number,'period'=>$period,'location'=>$location,'state'=>'draft','revision'=>1,'created_by'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('archive_records')->whereIn('id',$ids)->update(['bundle_id'=>$id,'updated_at'=>now()]);
            DB::table('archive_sequences')->where('kind',$kind)->update(['next_number'=>max((int)$seq->next_number,$number+1),'updated_at'=>now()]);
            $this->event($actor,'bundle_created',null,$id,['records'=>$ids,'number'=>$number,'kind'=>$kind,'initial_number'=>$legacyNumber]);return DB::table('archive_bundles')->where('id',$id)->first();
        });
    }
    public function updateBundle(User $actor,string $publicId,array $ids,string $location,bool $allowGaps): void
    {
        $this->access($actor,true);
        DB::transaction(function()use($actor,$publicId,$ids,$location,$allowGaps){
            $bundle=DB::table('archive_bundles')->where('public_id',$publicId)->lockForUpdate()->first();abort_if(!$bundle,404);abort_if($bundle->state==='retired',422,'Bundel yang dibubarkan tidak dapat diaktifkan kembali.');
            [$rows,$numbers]=$this->members($bundle->kind,$bundle->period,$ids);
            foreach($rows as $r)abort_if($r->bundle_id && (int)$r->bundle_id!==(int)$bundle->id,422,'Arsip sudah masuk bundel lain.');
            abort_if(max($numbers)-min($numbers)+1!==count($numbers)&&!$allowGaps,422,'Konfirmasi daftar nomor yang tidak berurutan.');
            $previous=DB::table('archive_records')->where('bundle_id',$bundle->id)->lockForUpdate()->pluck('id')->map(fn($n)=>(int)$n)->all();$sorted=$ids;sort($sorted);sort($previous);
            foreach(array_diff($previous,$ids) as $removed)abort_if(DB::table('peminjaman_minutas')->where('archive_record_id',$removed)->where('status','!=','Dikembalikan')->exists(),422,'Arsip yang sedang dipinjam tidak boleh dikeluarkan dari bundel.');
            $changed=$previous!==$sorted;
            if($changed){DB::table('archive_records')->where('bundle_id',$bundle->id)->update(['bundle_id'=>null,'updated_at'=>now()]);DB::table('archive_records')->whereIn('id',$ids)->update(['bundle_id'=>$bundle->id,'updated_at'=>now()]);}
            DB::table('archive_bundles')->where('id',$bundle->id)->update(['location'=>$location,'revision'=>$bundle->revision+($changed?1:0),'state'=>$changed?'draft':$bundle->state,'updated_at'=>now()]);
            $this->event($actor,'bundle_updated',null,$bundle->id,['before'=>$previous,'after'=>$ids,'location'=>$location]);
        });
    }
    public function finalize(User $actor,string $publicId): void
    {
        $this->access($actor,true);DB::transaction(function()use($actor,$publicId){$b=DB::table('archive_bundles')->where('public_id',$publicId)->lockForUpdate()->first();abort_if(!$b,404);$ids=DB::table('archive_records')->where('bundle_id',$b->id)->pluck('id')->all();abort_if(!$ids,422,'Bundel kosong.');$this->members($b->kind,$b->period,$ids);abort_if(DB::table('peminjaman_minutas')->whereIn('archive_record_id',$ids)->where('status','!=','Dikembalikan')->exists(),422,'Periksa dan kembalikan arsip yang sedang dipinjam sebelum menetapkan isi bundel.');DB::table('archive_bundles')->where('id',$b->id)->update(['state'=>'final','updated_at'=>now()]);$this->event($actor,'bundle_finalized',null,$b->id,['revision'=>$b->revision]);});
    }
    public function dissolve(User $actor,string $publicId): void
    {
        $this->access($actor,true);
        DB::transaction(function()use($actor,$publicId){
            $b=DB::table('archive_bundles')->where('public_id',$publicId)->lockForUpdate()->first();abort_if(!$b,404);abort_if($b->state==='retired',422,'Bundel sudah dibubarkan.');
            $ids=DB::table('archive_records')->where('bundle_id',$b->id)->lockForUpdate()->pluck('id')->all();
            abort_if(DB::table('peminjaman_minutas')->whereIn('archive_record_id',$ids)->where('status','!=','Dikembalikan')->exists(),422,'Selesaikan peminjaman sebelum membubarkan bundel.');
            DB::table('archive_records')->where('bundle_id',$b->id)->update(['bundle_id'=>null,'updated_at'=>now()]);
            DB::table('archive_bundles')->where('id',$b->id)->update(['state'=>'retired','revision'=>$b->revision+1,'updated_at'=>now()]);
            $this->event($actor,'bundle_retired',null,$b->id,['previous_records'=>$ids,'number'=>$b->number,'kind'=>$b->kind]);
        });
    }

    public function loan(User $actor,int $recordId,string $due,string $reason): int
    {
        $this->access($actor);return DB::transaction(function()use($actor,$recordId,$due,$reason){$r=DB::table('archive_records')->where('id',$recordId)->lockForUpdate()->first();abort_if(!$r,404);abort_unless($r->status==='received',422,'Arsip belum diterima fisiknya.');abort_if(DB::table('peminjaman_minutas')->where('archive_record_id',$recordId)->where('status','!=','Dikembalikan')->exists(),422,'Arsip sedang dipinjam.');$book=$this->book($r->kind,$r->book_id);$b=$r->bundle_id?DB::table('archive_bundles')->where('id',$r->bundle_id)->first():null;$id=DB::table('peminjaman_minutas')->insertGetId(['archive_record_id'=>$recordId,'no_akta'=>(string)$book->no_akta,'no_bundle'=>$b?($r->kind==='notaris'?'M-':'W-').$b->number:null,'nama_peminjam'=>$actor->nama_lengkap,'keperluan'=>$reason,'tanggal_pinjam'=>now()->toDateString(),'tanggal_kembali'=>$due,'status'=>'Dipinjam','created_by'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);$this->event($actor,'loan_created',$recordId,$r->bundle_id,['loan_id'=>$id,'due'=>$due]);return $id;});
    }
    public function returnLoan(User $actor,int $loanId): void
    {
        $this->access($actor,true);DB::transaction(function()use($actor,$loanId){$loan=DB::table('peminjaman_minutas')->where('id',$loanId)->lockForUpdate()->first();abort_if(!$loan||!$loan->archive_record_id,404);abort_if($loan->status==='Dikembalikan',422,'Peminjaman sudah ditutup.');DB::table('peminjaman_minutas')->where('id',$loanId)->update(['status'=>'Dikembalikan','is_terlambat'=>false,'updated_by'=>$actor->id,'updated_at'=>now()]);$r=DB::table('archive_records')->where('id',$loan->archive_record_id)->first();$this->event($actor,'loan_returned',(int)$loan->archive_record_id,$r?$r->bundle_id:null,['loan_id'=>$loanId]);});
    }
    public static function guardBookEdit(string $kind,string $bookId,string $date): void
    {
        if(!Schema::hasTable('archive_records'))return;
        $bundle=DB::table('archive_records as r')->join('archive_bundles as b','b.id','=','r.bundle_id')->where('r.kind',$kind)->where('r.book_id',$bookId)->first(['b.period']);
        if($bundle && substr($date,0,7)!==$bundle->period)throw ValidationException::withMessages(['tanggal'=>'Akta sudah masuk bundel arsip. Sesuaikan isi bundel terlebih dahulu sebelum memindahkan bulan/tahun akta.']);
    }
    public static function guardBookDelete(string $kind,string $bookId): void
    {
        if(Schema::hasTable('archive_records')&&DB::table('archive_records')->where('kind',$kind)->where('book_id',$bookId)->exists())throw ValidationException::withMessages(['arsip'=>'Akta sudah memiliki riwayat arsip. Batalkan pengajuan yang belum diterima sebelum menghapus; arsip diterima tidak boleh dihapus melalui buku akta.']);
    }
}
