<?php

namespace App\Livewire\Concerns;

use App\Api\Exceptions\ApiException;
use App\Api\Exceptions\Unauthenticated;
use App\Api\Exceptions\ValidationFailed;
use Closure;
use Illuminate\Support\Facades\Route;

/**
 * Run an API call from a Livewire action and show its errors in the right place:
 * field errors under the fields, rule errors as a toast or in $formError, 401 → sign in.
 *
 *     $this->callApi(fn () => $this->api()->endpoint('rooms')->create($data), onSuccess: fn () => ...);
 */
trait WithApiErrors
{
    /**
     * Message of the last business-rule error, for showing inside a form.
     */
    public ?string $formError = null;

    /**
     * The action (component method) whose call set $formError, so a page with several forms shows it only in the
     * form that failed: `@if ($this->errorFrom('saveTerm'))`.
     */
    public ?string $formErrorFor = null;

    /**
     * @template T
     *
     * @param  Closure(): T  $call
     * @param  array<string, string>  $fieldMap  API field → Livewire property (e.g. ['email' => 'form.email'])
     * @param  Closure(T): mixed|null  $onSuccess
     * @param  bool  $inline  false for side actions (AI, background work): the error is toasted only, so it does not
     *                        reappear in every form and pop-up on the page
     * @return T|null
     */
    protected function callApi(Closure $call, array $fieldMap = [], ?Closure $onSuccess = null, bool $toastErrors = true, bool $inline = true): mixed
    {
        $this->formError = null;
        $this->formErrorFor = null;
        $this->resetErrorBag();

        try {
            $result = $call();
        } catch (Unauthenticated) {
            $this->redirect(Route::has('login') ? route('login') : url('/login'));

            return null;
        } catch (ValidationFailed $exception) {
            foreach ($exception->errors as $field => $messages) {
                $this->addError($fieldMap[$field] ?? $this->mapField($field), (string) ($messages[0] ?? ''));
            }

            return null;
        } catch (ApiException $exception) {
            $this->formError = $inline ? $exception->getMessage() : null;
            $this->formErrorFor = $inline ? $this->currentAction() : null;
            $this->handleApiError($exception);

            if ($toastErrors || ! $inline) {
                $this->toast('error', $exception->getMessage(), $exception->status >= 500 && $exception->traceId ? __('Reference: :id', ['id' => $exception->traceId]) : null);
            }

            return null;
        }

        if ($onSuccess !== null) {
            $onSuccess($result);
        }

        return $result;
    }

    /**
     * The form error, only when one of these actions raised it.
     */
    public function errorFrom(string ...$actions): ?string
    {
        return in_array($this->formErrorFor, $actions, true) ? $this->formError : null;
    }

    /**
     * The outermost method of this component on the call stack: the Livewire action being run.
     */
    private function currentAction(): ?string
    {
        $action = null;

        foreach (debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT) as $frame) {
            if (($frame['object'] ?? null) === $this && ! str_contains($frame['function'], '{closure')) {
                $action = $frame['function'];
            }
        }

        return $action;
    }

    /**
     * Hook for components that react to specific error codes.
     */
    protected function handleApiError(ApiException $exception): void {}

    /**
     * Default field mapping: API "email" → Livewire "form.email" when the component has a `form` property.
     */
    protected function mapField(string $field): string
    {
        return property_exists($this, 'form') ? 'form.'.$field : $field;
    }

    protected function toast(string $type, string $title, ?string $message = null): void
    {
        $this->dispatch('toast', type: $type, title: $title, message: $message);
    }
}
