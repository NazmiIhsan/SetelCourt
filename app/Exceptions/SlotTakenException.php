<?php

namespace App\Exceptions;

/** The court is already booked (or held at checkout) for the requested time. */
class SlotTakenException extends \RuntimeException
{
}
