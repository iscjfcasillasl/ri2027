@include('partials.user-avatar', [
    'user' => $user ?? null,
    'name' => $name ?? null,
    'gender' => $gender ?? null,
    'avatarUrl' => $avatarUrl ?? null,
    'size' => $size ?? 'md',
    'id' => $id ?? null,
])
