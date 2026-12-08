@include(request()->is('admin', 'admin/*') ? 'admin.error' : 'site.error', ['status' => 500, 'message' => $exception->getMessage()])
