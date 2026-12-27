<?php

use App\Services\LoginIdService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('login_id', 30)->nullable()->unique()->after('id');
        });

        // Backfill existing accounts: workers use their employee code (JDA-XXXX),
        // internal users get a unique role-prefixed ID.
        $employeeCodes = [];
        if (Schema::hasTable('employees')) {
            foreach (DB::table('employees')->whereNotNull('user_id')->pluck('employee_code', 'user_id') as $userId => $code) {
                $employeeCodes[(int) $userId] = (string) $code;
            }
        }

        $used = DB::table('users')->whereNotNull('login_id')->pluck('login_id')->map(fn ($v) => LoginIdService::normalize((string) $v))->all();

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            if ($user->login_id) {
                continue;
            }

            $id = $employeeCodes[(int) $user->id] ?? null;
            if (! $id || in_array(LoginIdService::normalize($id), $used, true)) {
                $prefix = LoginIdService::prefixFor((string) $user->role);
                $n = 1;
                do {
                    $id = sprintf('%s-%04d', $prefix, $n++);
                } while (in_array($id, $used, true));
            }

            DB::table('users')->where('id', $user->id)->update(['login_id' => $id]);
            $used[] = $id;
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('login_id');
        });
    }
};
