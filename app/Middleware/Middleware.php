<?php
namespace App\Middleware;

interface Middleware {
  public function handle(callable $next);
}
