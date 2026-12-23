<?php

namespace App\Enum\Contact;

enum ContactSubject: string
{
    case NewDataset = 'new_dataset';
    case Feature = 'feature';
    case Bug = 'bug';
    case Partnership = 'partnership';
    case Other = 'other';
}
