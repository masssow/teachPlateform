<?php

namespace App\Domain\Profile;

interface AllowedProfileCatalogInterface
{
    /** @return array<int,array{code:string,label:string}> */
    public function languages(): array;

    /** @return array<int,array{id:string,label:string,offsetMinutes:int}> */
    public function timezones(): array;
}
