Cowegis geocode widget
======================

[![Build Status](https://img.shields.io/github/actions/workflow/status/cowegis/cowegis-contao-geocode-widget-bundle/diagnostics.yml?branch=master&logo=githubactions&logoColor=%23fff&style=flat-squar)](https://github.com/cowegis/cowegis-contao-geocode-widget-bundle/actions)
[![Version](http://img.shields.io/packagist/v/netzmacht/contao-leaflet-geocode-widget.svg?style=flat-square)](http://packagist.org/packages/cowegis/cowegis-contao-geocode-widget-bundle)
[![License](http://img.shields.io/packagist/l/netzmacht/contao-leaflet-geocode-widget.svg?style=flat-square)](http://packagist.org/packages/cowegis/cowegis-contao-geocode-widget-bundle)
[![Downloads](http://img.shields.io/packagist/dt/netzmacht/contao-leaflet-geocode-widget.svg?style=flat-square)](http://packagist.org/packages/cowegis/cowegis-contao-geocode-widget-bundle)

This extension provides a widget to pick coordinates from a map. It uses the leaflet framework.

Requirements
------------

 - Contao ^4.13||^5.0
 - PHP ^8.2


Install
-------

### 1. Install using composer

```bash
php composer.phar require cowegis/cowegis-contao-geocode-widget-bundle

```

### 2. Use the widget

#### Coordinates only

The widget is used to add a map icon which opens a map in a pop-up. You can enter an address in the search field and
press Enter to resolve it. Either a list of suggested addresses is displayed or a marker is placed on the map.
The marker can still be positioned using the mouse. Click on the ‘Apply’ button to apply the geocoordinates.

```php
$GLOBALS['TL_DCA']['tl_example']['fields']['coordinates'] = [
    'label'     => ['Coordinates', 'Enter the coordinates - comma separated as \'latitude,longitude\'.'],
    'inputType' => 'cowegis_geocode',
    'eval'      => [
        'tl_class' => 'w50',
    ],
    'sql' => 'varchar(255) NOT NULL default \'\''
];
```
However, if you already have input fields for the address, such as postcode, town and street, you don't want to have
to enter this information again in the search field in the pop-up.

With the appropriate information in the DCA, you can automatically transfer this information to the search field – here
is an example for fields `street`, `zip` and `city` and country fixed as "Deutschland":

```php
$GLOBALS['TL_DCA']['tl_example']['fields']['coordinates'] = [
    'label'     => ['Coordinates', 'Enter the coordinates - comma separated as \'latitude,longitude\'.'],
    'inputType' => 'cowegis_geocode',
    'eval'      => [
        'query_pattern'    => '#ctrl_street# #ctrl_zip# #ctrl_city#, Deutschland',
        'urlTemplate'      => 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
        'attribution'      => 'Tiles style by <a href="https://www.hotosm.org/" target="_blank">Humanitarian OpenStreetMap Team</a> hosted by <a href="https://openstreetmap.fr/" target="_blank">OpenStreetMap France</a>',
        'tl_class'         => 'w50',
    ],
    'sql' => 'varchar(255) NOT NULL default \'\''
];
```

The information is as follows:

- `query_pattern`: Pattern as it appears in the search input in the pop-up - the field IDs with `#<id>#`
- `urlTemplate`: Template for the map
- `attribution`: Note on the map layer

#### Input and storage format

By default, the widget shows one input and stores the coordinates comma separated as `latitude,longitude` in a text
column. Both the input and the storage format can be configured independently.

```php
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\GeoJsonStorage;
use Cowegis\Bundle\ContaoGeocodeWidget\Widget\CoordinateInput;

$GLOBALS['TL_DCA']['tl_example']['fields']['position'] = [
    'label'     => ['Position', 'Enter the latitude and the longitude.'],
    'inputType' => 'cowegis_geocode',
    'eval'      => [
        'coordinateInput'   => CoordinateInput::Split,
        'coordinateStorage' => GeoJsonStorage::class,
        'tl_class'          => 'w50',
    ],
    'sql' => 'json NULL',
];
```

`eval.coordinateInput` defines how the coordinates are entered, using the
`Cowegis\Bundle\ContaoGeocodeWidget\Widget\CoordinateInput` enum:

- `CoordinateInput::Combined` (default): One input containing `latitude,longitude`.
- `CoordinateInput::Split`: Two inputs, one for the latitude and one for the longitude. Both have to be filled.

`eval.coordinateStorage` defines the class which converts the coordinates from and to the stored value:

- `Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\TextStorage` (default): Stores `latitude,longitude` as string.
- `Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\GeoJsonStorage`: Stores a GeoJSON point, e.g.
  `{"type":"Point","coordinates":[13.404954,52.520008]}`. Note that GeoJSON uses the order longitude, latitude.
  Define the column as string, e.g. `'sql' => 'json NULL'`. Contao binds the value using `sql.type`, so the Doctrine
  JSON type of `'sql' => ['type' => 'json']` would encode the already encoded GeoJSON again.

To support another storage format, implement `Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\CoordinateStorage`
and configure the class name. The class must not require any constructor arguments.

The widget validates that the latitude is between -90 and 90 and the longitude between -180 and 180. The `multiple`
option is only supported with the combined input and the text storage.

#### Coordinates and radius

To pick the radius in meters as well, you have to configure the `eval.radius` option for the related radius field.
The radius field should be a simple text input. The `default`, `minval` and `maxval` flags are passed to the geocode
widget so that only radius in that boundary can be chosen.

The radius field is optional. If it is not rendered, e.g. because it is not selected when editing multiple records,
the map only picks the position.

```php
$GLOBALS['TL_DCA']['tl_page']['fields']['coordinates'] = [
    'label'     => ['Coordinates', 'Enter the coordinates - comma separated as \'latitude,longitude\'.'],
    'inputType' => 'cowegis_geocode',
    'eval'      => [
        'tl_class' => 'w50',
        'radius'   => 'radius'
    ],
    'sql' => 'varchar(255) NOT NULL default \'\''
];

$GLOBALS['TL_DCA']['tl_page']['fields']['radius'] = [
    'label'     => ['Radius', 'Specification of the radius in metres.'],
    'inputType' => 'cowegis_radius', // Optional, you can use a text widget as well
    'eval'      => [
        'default'  => 500,
        'minval'   => 100,
        'maxval'   => 5000,
        'steps'    => 100, // Round value to the closest 100 m.
        'tl_class' => 'w50',
    ],
    'sql' => 'varchar(255) NOT NULL default \'\''
];
```

If you want to add a wizard icon to the radius field as well, you only have to reference the coordinate field.

```php
$GLOBALS['TL_DCA']['tl_page']['fields']['radius'] = [
    'label'     => ['Radius', 'Specification of the radius in metres.'],
    'inputType' => 'cowegis_radius',
    'eval'      => [
        'rgxp'        => 'natural',
        'default'     => 500,
        'minval'      => 100,
        'maxval'      => 5000,
        'tl_class'    => 'w50 wizard',
        'coordinates' => 'coordinates'
    ],
    'sql' => 'varchar(255) NOT NULL default \'\''
];
```
