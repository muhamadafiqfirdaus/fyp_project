<?php

namespace App\Enums;

enum PostingTrackingStatus: string
{
    case Saved = 'saved';
    case Applied = 'applied';
    case Interview = 'interview';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
