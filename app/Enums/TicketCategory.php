<?php

namespace App\Enums;

enum TicketCategory: string
{
    case Bug = 'bug';
    case Feature = 'feature';
    case Question = 'question';
}
