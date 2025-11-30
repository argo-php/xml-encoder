# argo-php/xml-encoder

Extension for `argo-php/serializer` for encoding and decoding XML

Usage:
```php
$serializer = new \Argo\Serializer\Serializer\Serializer(
    $normalizers, 
    [new \Argo\Serializer\XmlEncoder\XmlEncoder()]
);
$jsonContent = $serializer->serialize(['hello'], 'xml');
```
