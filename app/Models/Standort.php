<?php

namespace App\Models;

/**
 * Schulverwaltung, Schulanlage oder weiterer Standort.
 *
 * @property string $id
 * @property string $site_key
 * @property string $name
 * @property string|null $authority_name
 * @property string|null $street
 * @property string|null $postal_code
 * @property string|null $locality
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $website_url
 * @property string|null $school_level
 */
class Standort extends Inhalt
{
    protected $table = 'school_sites';
}
