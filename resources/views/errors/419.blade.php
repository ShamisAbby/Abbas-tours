@include(request()->is('admin', 'admin/*') ? 'admin.error' : 'site.error', ['status' => 419, 'message' => $exception->getMessage()])
