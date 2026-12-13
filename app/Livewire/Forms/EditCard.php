<?php

namespace App\Livewire\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;

class EditCard extends Form
{
    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('nullable|string')]
    public ?string $notes = '';

    #[Validate('nullable|string')]
    public ?string $priority = null;

    #[Validate('nullable|date')]
    public ?string $due_date = null;

    #[Validate('boolean')]
    public bool $is_done = false;
}
