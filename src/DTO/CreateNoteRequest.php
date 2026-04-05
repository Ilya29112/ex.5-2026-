<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class CreateNoteRequest
{
    #[Assert\NotBlank(message: 'Title cannot be empty')]
    public string $title;

    public ?string $content = null;
}
