@include('errors.layout', [
    'code' => '403',
    'title' => 'Akses ditolak',
    'message' => (isset($exception) && $exception->getMessage()) ? $exception->getMessage() : 'Anda tidak memiliki hak akses ke halaman ini.',
])
