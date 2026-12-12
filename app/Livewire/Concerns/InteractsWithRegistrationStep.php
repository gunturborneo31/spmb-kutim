<?php

namespace App\Livewire\Concerns;

use App\Enums\RegistrationStep;
use App\Models\Registration;
use Livewire\Attributes\Locked;

/**
 * Shared behaviour for the wizard step components: the bound registration,
 * edit authorization, and moving between steps.
 */
trait InteractsWithRegistrationStep
{
    #[Locked]
    public Registration $registration;

    protected function authorizeEdit(): void
    {
        $this->authorize('update', $this->registration);
    }

    /**
     * Go to the step after the given one (or the summary if it was the last).
     */
    protected function continueAfter(RegistrationStep $current): void
    {
        $steps = $this->registration->refresh()->steps();
        $index = array_search($current, $steps, true);
        $next = $steps[$index === false ? 0 : $index + 1] ?? RegistrationStep::Summary;

        $this->redirectRoute('pendaftar.formulir', ['langkah' => $next->value], navigate: true);
    }

    public function previousStepUrl(RegistrationStep $current): ?string
    {
        $steps = $this->registration->steps();
        $index = array_search($current, $steps, true);

        if ($index === false || $index === 0) {
            return null;
        }

        return route('pendaftar.formulir', ['langkah' => $steps[$index - 1]->value]);
    }

    /**
     * Turn empty strings from inputs into nulls before saving.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function nullIfBlank(array $values): array
    {
        return array_map(fn (mixed $value): mixed => $value === '' ? null : $value, $values);
    }
}
