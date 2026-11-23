<?php

declare(strict_types=1);

namespace sabat24\Browsing;

enum Transport: string
{
    case HttpClient = 'http_client';
    case HttpBrowser = 'http_browser';
    case Chrome = 'chrome';
}
