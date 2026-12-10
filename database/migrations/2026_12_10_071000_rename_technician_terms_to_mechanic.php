<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function ($table): void {
            if (Schema::hasColumn('job_cards', 'technician_id')) {
                $table->renameColumn('technician_id', 'mechanic_id');
            }
        });

        Schema::table('service_logs', function ($table): void {
            if (Schema::hasColumn('service_logs', 'technician_remarks')) {
                $table->renameColumn('technician_remarks', 'mechanic_remarks');
            }
        });

        $this->renameRole('technician', 'mechanic');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('job_cards', function ($table): void {
            if (Schema::hasColumn('job_cards', 'mechanic_id')) {
                $table->renameColumn('mechanic_id', 'technician_id');
            }
        });

        Schema::table('service_logs', function ($table): void {
            if (Schema::hasColumn('service_logs', 'mechanic_remarks')) {
                $table->renameColumn('mechanic_remarks', 'technician_remarks');
            }
        });

        $this->renameRole('mechanic', 'technician');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function renameRole(string $from, string $to): void
    {
        $oldRoles = DB::table('roles')->where('name', $from)->get();

        foreach ($oldRoles as $oldRole) {
            $newRole = DB::table('roles')
                ->where('name', $to)
                ->where('guard_name', $oldRole->guard_name)
                ->first();

            if (! $newRole) {
                DB::table('roles')->where('id', $oldRole->id)->update(['name' => $to]);

                continue;
            }

            $roleAssignments = DB::table('model_has_roles')
                ->where('role_id', $oldRole->id)
                ->get(['model_id', 'model_type']);

            foreach ($roleAssignments as $assignment) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $newRole->id,
                    'model_id' => $assignment->model_id,
                    'model_type' => $assignment->model_type,
                ]);
            }

            $permissions = DB::table('role_has_permissions')
                ->where('role_id', $oldRole->id)
                ->get(['permission_id']);

            foreach ($permissions as $permission) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'role_id' => $newRole->id,
                    'permission_id' => $permission->permission_id,
                ]);
            }

            DB::table('model_has_roles')->where('role_id', $oldRole->id)->delete();
            DB::table('role_has_permissions')->where('role_id', $oldRole->id)->delete();
            DB::table('roles')->where('id', $oldRole->id)->delete();
        }
    }
};
