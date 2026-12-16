<?php

namespace App\Enum\Analytics;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum EmailStatus: string implements TranslatableInterface
{
    case Sent = 'sent';
    /** The mail server refused the email: SentEmailRecipient::$error gives the reason. */
    case Failed = 'failed';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('admin.sent_email.statuses.'.$this->value, locale: $locale);
    }
}
