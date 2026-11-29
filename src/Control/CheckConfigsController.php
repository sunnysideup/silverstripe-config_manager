<?php

namespace Sunnysideup\ConfigManager\Control;

use Override;
use Sunnysideup\WebpackRequirementsBackend\View\RequirementsBackendForWebpack;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Config\Config;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use Sunnysideup\ConfigManager\Api\ConfigList;
use Sunnysideup\ConfigManager\View\YmlProvider;
use Sunnysideup\TableFilterSort\Api\TableFilterSortAPI;

/**
 * Class \Sunnysideup\ConfigManager\Control\CheckConfigsController
 *
 */
class CheckConfigsController extends Controller
{
    protected $title = 'Check configs';

    protected $description = 'Runs through all classes and looks for private statics';

    private static $url_segment = 'dev/checkconfigs';

    /**
     * Defines methods that can be called directly.
     *
     * @var array
     */
    private static $allowed_actions = [
        'index' => 'ADMIN',
        'location' => 'ADMIN',
        'package' => 'ADMIN',
        'model' => 'ADMIN',
    ];

    public function Title()
    {
        return $this->title;
    }

    public function location()
    {
        $location = $this->request->param('ID');
        if (! $location) {
            die('please set a location in the url /dev/checkconfigs/location/framework/ - e.g. framework');
        }

        return (YmlProvider::create())->getYmlForLocation($location);
    }

    public function model()
    {
        return (YmlProvider::create())
            ->getModel()
        ;
    }

    public function package()
    {
        return (YmlProvider::create())->getYmlForPackage($this->request->param('ID'), $this->request->param('OtherID'));
    }

    public function index($request)
    {
        if (class_exists(RequirementsBackendForWebpack::class, true)) {
            Config::modify()->set(
                RequirementsBackendForWebpack::class,
                'enabled',
                false
            );
        }

        TableFilterSortAPI::include_requirements(
            $tableSelector = '.tfs-holder',
            $blockArray = [],
            $jqueryLocation = 'https://code.jquery.com/jquery-3.5.1.min.js',
            $includeInPage = false,
            $jsSettings = [
                'rowRawData' => $this->Data(),
                'scrollToTopAtPageOpening' => true,
                'sizeOfFixedHeader' => 0,
                'maximumNumberOfFilterOptions' => 20,
                'filtersParentPageID' => '',
                'favouritesParentPageID' => '',
                'visibleRowCount' => 20,
                'startWithOpenFilter' => true,
                'dataDictionary' => [
                    'Type' => [
                        'Label' => 'Type',
                        'CanFilter' => true,
                    ],
                    'Vendor' => [
                        'Label' => 'Vendor',
                        'CanFilter' => true,
                    ],
                    'Package' => [
                        'Label' => 'Package',
                        'CanFilter' => true,
                    ],
                    'ShorterClassName' => [
                        'Label' => 'Class',
                        'CanFilter' => true,
                    ],
                    'Property' => [
                        'Label' => 'Property',
                        'CanFilter' => true,
                    ],
                    'IsDefault' => [
                        'Label' => 'Is Default',
                        'CanFilter' => true,
                    ],
                    'HasDefault' => [
                        'Label' => 'Has Default',
                        'CanFilter' => false,
                    ],
                    'HasValue' => [
                        'Label' => 'Has Value',
                        'CanFilter' => true,
                    ],
                    'Value' => [
                        'Label' => 'Value',
                        'CanFilter' => false,
                    ],
                    'Default' => [
                        'Label' => 'Default Value',
                        'CanFilter' => false,
                    ],
                ],
            ]
        );

        return $this->renderWith('Sunnysideup/ConfigManager/Control/CheckConfigsTable');
    }

    public function Data()
    {
        $list = ConfigList::create();
        $list = $list->getListOfConfigs();
        ksort($list);
        $finalArray = [];
        $count = 0;
        foreach ($list as $values) {
            ++$count;
            $id = 'row' . $count;
            $finalArray[$id] = [];
            $finalArray[$id]['Vendor'] = $values['Vendor'];
            $finalArray[$id]['Package'] = $values['Package'];
            $finalArray[$id]['ShorterClassName'] = $values['ShorterClassName'];
            $finalArray[$id]['Property'] = $values['Property'];
            $finalArray[$id]['Type'] = $values['Type'];
            $finalArray[$id]['IsDefault'] = $values['IsDefault'] ? 'yes' : 'no';
            $finalArray[$id]['HasDefault'] = $values['HasDefault'] ? 'yes' : 'no';
            $finalArray[$id]['HasValue'] = $values['HasValue'] ? 'yes' : 'no';
            $finalArray[$id]['Value'] = '<pre>' . htmlspecialchars(print_r($values['Value'], true)) . '</pre>';
            $finalArray[$id]['Default'] = '<pre>' . htmlspecialchars(print_r($values['Default'], true)) . '</pre>';
        }

        return $finalArray;
    }

    #[Override]
    protected function init()
    {
        parent::init();
        if (! Permission::check('Admin')) {
            return Security::permissionFailure($this);
        }

        return null;
    }
}
