<?php

namespace App\Providers;

use App\Http\Requests\AlertChannels\UpdateAlertChannelRequest;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\Combined\AnyOf;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ObjectType as OpenApiObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType as OpenApiStringType;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Scramble::afterOpenApiGenerated(function (OpenApi $openApi): void {
            $this->addTimestampFormats($openApi);
            $this->addNotFoundResponses($openApi);
            $this->removeUnreachableAuthorizationResponses($openApi);
            $this->fixUpdateAlertChannelSchema($openApi);
        });
    }

    /**
     * Scramble sees formatTimestamp(?CarbonInterface): ?string but can't
     * infer format: date-time from the method body.
     */
    private function addTimestampFormats(OpenApi $openApi): void
    {
        foreach ($openApi->components->schemas as $schema) {
            if (! $schema instanceof Schema || ! $schema->type instanceof OpenApiObjectType) {
                continue;
            }

            foreach ($schema->type->properties as $name => $property) {
                if (str_ends_with($name, '_at') && $property instanceof OpenApiStringType) {
                    $property->format('date-time');
                }
            }
        }
    }

    /**
     * Controllers use manual findOrFail() scoped to the authenticated user
     * instead of route model binding, so Scramble doesn't auto-detect 404.
     */
    private function addNotFoundResponses(OpenApi $openApi): void
    {
        $notFoundBody = (new OpenApiObjectType)
            ->addProperty('message', (new OpenApiStringType)->setDescription('Error overview.'))
            ->setRequired(['message']);

        foreach ($openApi->paths as $path) {
            if (! str_contains($path->path, '{')) {
                continue;
            }

            foreach ($path->operations as $operation) {
                $hasFourOhFour = collect($operation->responses)
                    ->contains(function ($r) {
                        $resolved = $r instanceof Reference ? $r->resolve() : $r;

                        return $resolved instanceof Response && $resolved->code === 404;
                    });

                if ($hasFourOhFour) {
                    continue;
                }

                $operation->addResponse(
                    Response::make(404)
                        ->setDescription('Not found')
                        ->setContent('application/json', Schema::fromType($notFoundBody->clone()))
                );
            }
        }
    }

    /**
     * ChecksController and IncidentsController call Gate::authorize() after
     * the ownership-scoped findOrFail(), so a non-owner always hits 404
     * before the Gate check. The 403 Scramble infers is unreachable.
     */
    private function removeUnreachableAuthorizationResponses(OpenApi $openApi): void
    {
        $paths = ['monitors/{monitor}/checks', 'monitors/{monitor}/incidents'];

        foreach ($openApi->paths as $path) {
            if (! in_array($path->path, $paths)) {
                continue;
            }

            foreach ($path->operations as $operation) {
                $operation->responses = array_values(array_filter(
                    $operation->responses ?? [],
                    function ($r) {
                        if ($r instanceof Response) {
                            return $r->code !== 403;
                        }

                        if ($r instanceof Reference) {
                            $resolved = $r->resolve();

                            return ! ($resolved instanceof Response && $resolved->code === 403);
                        }

                        return true;
                    },
                ));
            }
        }
    }

    /**
     * Scramble can't evaluate UpdateAlertChannelRequest's runtime DB lookup
     * that determines webhook-vs-email validation. It falls back to the
     * else-branch (email only). Patch to show both variants.
     */
    private function fixUpdateAlertChannelSchema(OpenApi $openApi): void
    {
        $schemaName = UpdateAlertChannelRequest::class;

        if (! $openApi->components->hasSchema($schemaName)) {
            return;
        }

        $schema = $openApi->components->getSchema($schemaName);

        if (! $schema instanceof Schema || ! $schema->type instanceof OpenApiObjectType) {
            return;
        }

        $urlTarget = (new OpenApiStringType)->setMax(2048);
        $urlTarget->format('uri');

        $emailTarget = (new OpenApiStringType)->setMax(255);
        $emailTarget->format('email');

        $anyOf = new AnyOf;
        $anyOf->setItems([$urlTarget, $emailTarget]);
        $anyOf->setDescription('URL (for webhook channels) or email address (for email channels).');

        $schema->type->addProperty('target', $anyOf);
    }
}
