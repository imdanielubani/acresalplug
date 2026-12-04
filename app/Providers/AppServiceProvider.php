<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\ApplicationDocument;
use App\Models\Disclosure;
use App\Models\DocumentType;
use App\Models\EiaApplication;
use App\Models\EiaCategory;
use App\Models\FinalCertificate;
use App\Models\Review;
use App\Models\TechnicalReview;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Relation::morphMap([
            'eia_application' => EiaApplication::class,
            'disclosure' => Disclosure::class,
            'technical_review' => TechnicalReview::class,
            'final_certificate' => FinalCertificate::class,
        ]);

        $this->recordActivity();
    }

    /** Writes an activity log entry whenever a tracked model changes or someone signs in or out. */
    private function recordActivity(): void
    {
        $tracked = [
            User::class,
            EiaApplication::class,
            EiaCategory::class,
            DocumentType::class,
            ApplicationDocument::class,
            Disclosure::class,
            TechnicalReview::class,
            FinalCertificate::class,
            Review::class,
        ];

        foreach ($tracked as $class) {
            $class::created(fn (Model $model) => $this->log('created', $model));
            $class::updated(fn (Model $model) => $this->log('updated', $model));
            $class::deleted(fn (Model $model) => $this->log('deleted', $model));
        }

        Event::listen(Login::class, fn (Login $event) => $this->write(
            $event->user->getKey(), 'login', null, "{$event->user->name} signed in"
        ));

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                $this->write($event->user->getKey(), 'logout', null, "{$event->user->name} signed out");
            }
        });
    }

    private function log(string $action, Model $model): void
    {
        // Seeders, migrations and tinker are not user activity
        if (app()->runningInConsole()) {
            return;
        }

        $ignored = ['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by'];

        if ($action === 'updated') {
            $new = Arr::except($model->getChanges(), $ignored);

            // Only timestamps or audit columns changed
            if (! $new) {
                return;
            }

            $properties = ['old' => array_intersect_key($model->getRawOriginal(), $new), 'new' => $new];
        } else {
            $properties = ['attributes' => Arr::except($model->getAttributes(), $ignored)];
        }

        $this->write(Auth::id(), $action, $model, $this->describe($action, $model), $properties);
    }

    private function describe(string $action, Model $model): string
    {
        $label = match (true) {
            $model instanceof User => 'user',
            $model instanceof EiaApplication => 'application',
            $model instanceof EiaCategory => 'category',
            $model instanceof DocumentType => 'document field',
            $model instanceof ApplicationDocument => 'application document',
            $model instanceof Disclosure => 'disclosure letter',
            $model instanceof TechnicalReview => 'technical review letter',
            $model instanceof FinalCertificate => 'final certificate',
            $model instanceof Review => 'review decision',
            default => class_basename($model),
        };

        $name = $model instanceof Review
            ? $model->decision->value.' on application #'.$model->eia_application_id
            : ($model->name ?? $model->title ?? $model->reference_no ?? '#'.$model->getKey());

        return ucfirst($action)." {$label} \"{$name}\"";
    }

    private function write(?int $userId, string $action, ?Model $subject, string $description, ?array $properties = null): void
    {
        // A logging problem must never break the request that triggered it
        try {
            ActivityLog::create([
                'user_id' => $userId,
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'description' => $description,
                'properties' => $properties,
                'ip_address' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}