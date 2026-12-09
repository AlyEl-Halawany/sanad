<?php

namespace App\Contracts;

use App\Services\Drafting\DraftRequest;

interface ReplyDrafter
{
    public function provider(): string;

    public function model(): string;

    /**
     * Returns the reply body only. Citations are attached by the composer, never
     * invented by the drafter.
     */
    public function draft(DraftRequest $request): string;
}
