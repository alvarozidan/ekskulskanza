public function kelolaAbsensi(User $user, EkskulSession $sesi): bool
{
    return $user->can('view', $sesi->extracurricular);
}
