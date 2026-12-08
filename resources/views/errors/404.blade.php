@include(request()->is('admin', 'admin/*') ? 'admin.error' : 'site.error', ['status' => 404, 'message' => $exception->getMessage()])
