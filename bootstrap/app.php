<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel 11 trở đi không còn app/Http/Kernel.php: đăng ký middleware ngay tại đây. · [TV1]

        // Tên ngắn để dùng trong routes: ->middleware(['auth', 'admin'])
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // Chạy ở MỌI request của nhóm web, sau khi session đã khởi động:
        // tài khoản bị khóa bị đăng xuất ngay ở request kế tiếp
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);

        // Chưa đăng nhập mà vào trang cần đăng nhập → về trang đăng nhập;
        // đã đăng nhập mà mở /dang-nhap, /dang-ky → về trang chủ
        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (): string => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Request gọi bằng fetch (Accept: application/json) nhận lỗi dạng JSON để JS hiện toast,
        // request thường nhận trang lỗi thiết kế riêng trong resources/views/errors
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
