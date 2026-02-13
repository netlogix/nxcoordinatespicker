<?php

declare(strict_types=1);

namespace Netlogix\Nxcoordinatespicker\Form\Element;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\StringUtility;

class CoordinatesPickerElement extends AbstractFormElement
{
    public function __construct(
        protected readonly PageRenderer $pageRenderer,
        #[
            Autowire(
                expression: 'service("extension-configuration").get("nxcoordinatespicker", "googleMapsApiKey")',
            ),
        ]
        private readonly string $googleMapsApiKey,
        #[
            Autowire(
                expression: 'service("extension-configuration").get("nxcoordinatespicker", "defaultLatitude")',
            ),
        ]
        private readonly string $defaultLatitude,
        #[
            Autowire(
                expression: 'service("extension-configuration").get("nxcoordinatespicker", "defaultLongitude")',
            ),
        ]
        private readonly string $defaultLongitude,
    ) {}

    public function render(): array
    {
        $this->pageRenderer->loadJavaScriptModule('@netlogix/nxcoordinatespicker/coordinates-picker-element.js');

        $nonceAttribute = $GLOBALS['TYPO3_REQUEST']->getAttribute('nonce');

        $parameterArray = $this->data['parameterArray'];
        if (!$parameterArray['itemFormElValue'] || $parameterArray['itemFormElValue'] == 1) {
            $parameterArray['itemFormElValue'] = json_encode([
                'latitude' => (float) $this->defaultLatitude,
                'longitude' => (float) $this->defaultLongitude,
            ]);
        }

        $mapId = StringUtility::getUniqueId('nx-coordinates-picker-map-');

        $html = [];
        $html[] = sprintf(
            '<input type="hidden" name="%s" value="%s">',
            htmlspecialchars((string) $parameterArray['itemFormElName']),
            htmlspecialchars((string) $parameterArray['itemFormElValue']),
        );
        $html[] = sprintf('<div id="%s" style="height: 800px;"></div>', $mapId);
        $html[] = sprintf(
            '<script nonce="%s">
                (g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})({
                    key: "%s",
                    v: "quarterly",
                  });
            </script>',
            $nonceAttribute->consume(),
            $this->googleMapsApiKey,
        );
        $html[] = sprintf(
            '<script nonce="%s" type="module">
                import {CoordinatesPickerElement} from "@netlogix/nxcoordinatespicker/coordinates-picker-element.js";
                new CoordinatesPickerElement("%s", "%s");
            </script>',
            $nonceAttribute->consume(),
            $parameterArray['itemFormElName'],
            $mapId,
        );

        $result = $this->initializeResultArray();
        $result['html'] = implode('', $html);

        return $result;
    }
}
