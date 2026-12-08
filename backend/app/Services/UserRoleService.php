<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class UserRoleService
{
    public const NAMES=['Super Admin','Admin','Asisten','Arsip'];
    public function resolve(Request $request, ?User $target): array
    {
        $actor=$request->user();
        $before=$target?$target->roles:[];
        if(!$actor->hasRole('Admin','Super Admin')){
            if($request->has('roles')){ $proposed=$request->input('roles');$a=$before;$b=is_array($proposed)?$proposed:[];sort($a);sort($b);abort_unless($a===$b,403,'Anda tidak boleh mengubah role akun.'); }
            return $before;
        }
        $request->validate(['roles'=>['sometimes','array','min:1','max:4'],'roles.*'=>['required',Rule::in(self::NAMES)]]);
        $roles=$request->has('roles')?$request->input('roles'):($target && $request->input('level_user')===$target->level_user?$before:[$request->input('level_user')]);
        abort_unless(count($roles)>0 && count(array_diff($roles,self::NAMES))===0,422,'Role tidak valid.');
        $roles=array_values(array_filter(self::NAMES,fn($r)=>in_array($r,$roles,true)));
        if(!$actor->hasRole('Super Admin')){
            $privileged=fn($r)=>array_values(array_filter(self::NAMES,fn($n)=>in_array($n,['Admin','Super Admin'])&&in_array($n,$r,true)));
            abort_unless($privileged($before)===$privileged($roles),403,'Hanya Super Admin yang boleh memberikan atau mencabut role Admin/Super Admin.');
        }
        if($target && in_array('Super Admin',$before,true) && !in_array('Super Admin',$roles,true)) abort_if(User::whereIn('level_user',['Super Admin','SuperAdmin'])->count()<=1,422,'Super Admin terakhir tidak dapat dihapus perannya.');
        return $roles;
    }
    public function sync(User $target, array $roles, User $actor, array $before): void
    {
        DB::table('user_roles')->where('user_id',$target->id)->delete();
        foreach($roles as $role) DB::table('user_roles')->insert(['user_id'=>$target->id,'role_id'=>DB::table('roles')->where('name',$role)->value('id')]);
        $a=$before;$b=$roles;sort($a);sort($b);
        if($a!==$b) DB::table('role_changes')->insert(['user_id'=>$target->id,'actor_id'=>$actor->id,'before_roles'=>json_encode($before),'after_roles'=>json_encode($roles),'created_at'=>now()]);
    }
}
