<?php
namespace App\Extension;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Illuminate\Support\Str;

class AuthHeaderScramble extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $isUserRoute = Str::contains($routeInfo->route->uri(), ['user']);
        if ($isUserRoute || $routeInfo->route->uri() === 'api/v1/auth/logout') {
            $operation->addParameters([
                Parameter::make('Authorization', 'header')
                    ->setSchema(
                        Schema::fromType(new StringType())
                    )
                    ->required(true)
                    ->example('Bearer token')
            ]);
        }
    }
}
