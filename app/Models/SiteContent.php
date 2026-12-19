<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['values' => 'array'];
    }

    public static function defaults(): array
    {
        return [
            'announcement' => 'Software, consultoría y productos tecnológicos en Chiclayo.',
            'hero_title' => 'Tecnología que impulsa tus ideas.',
            'hero_description' => 'Soluciones de software, asesoría informática y productos tecnológicos. Conoce lo que podemos hacer por tu próximo proyecto.',
            'about_text' => 'En REC TECHNOLOGY S.A.C. desarrollamos soluciones de software adaptadas a las necesidades de cada cliente. Combinamos desarrollo tecnológico, consultoría informática y productos para ayudar a las organizaciones a resolver problemas concretos.',
            'software_description' => 'Soluciones de software adaptadas a las necesidades y procesos de tu organización.',
            'consulting_description' => 'Orientación informática para evaluar necesidades y tomar decisiones sobre tecnología.',
            'products_description' => 'Consulta nuestro catálogo y prepara una solicitud con los productos que necesitas.',
            'contact_email' => 'facturacion@rectechnology.com.pe',
            'contact_phone' => '999564814',
            'contact_address' => 'Av. Salaverry 187, P. J. José Olaya, Chiclayo, Lambayeque',
            'hero_image' => null,
        ];
    }

    public static function current(): array
    {
        return array_replace(static::defaults(), static::where('key', 'main')->first()?->values ?? []);
    }
}
