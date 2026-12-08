<?php

namespace Amazon\Pay\Test\Unit\Helper;

use Amazon\Pay\Domain\AmazonAddress;
use Amazon\Pay\Helper\Address;
use Magento\Customer\Api\AddressMetadataInterface;
use Magento\Customer\Api\Data\AddressInterfaceFactory;
use Magento\Customer\Api\Data\RegionInterfaceFactory;
use Magento\Customer\Model\Data\Address as CustomerAddress;
use Magento\Customer\Model\Data\Region as CustomerRegion;
use Magento\Directory\Model\Region;
use Magento\Directory\Model\RegionFactory;
use Magento\Directory\Model\ResourceModel\Region\Collection;
use Magento\Eav\Model\Config;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ProductMetadataInterface;
use PHPUnit\Framework\TestCase;

class AddressTest extends TestCase
{
    public function testTranslatedRegionIsResolved()
    {
        $this->assertRegionConversion('東京都', 'JP', null, 621, 'Tokyo');
    }

    public function testDefaultNameIsResolvedBeforeTranslations()
    {
        $this->assertRegionConversion('Tokyo', 'JP', 'name', 621, 'Tokyo');
    }

    public function testCodeIsResolvedBeforeNames()
    {
        $this->assertRegionConversion('13', 'JP', 'code', 621, 'Tokyo');
    }

    public function testUnknownRegionRemainsFreeText()
    {
        $this->assertRegionConversion('Unknown prefecture', 'JP', null, null, 'Unknown prefecture');
    }

    public function testTranslationFromAnotherCountryIsNotUsed()
    {
        $this->assertRegionConversion('東京都', 'US', null, null, '東京都');
    }

    public function testMissingCountryDoesNotResolveTranslatedRegion()
    {
        $this->assertRegionConversion('東京都', '', null, null, '東京都');
    }

    public function testEmptyRegionRemainsEmpty()
    {
        $this->assertRegionConversion('', 'JP', null, null, null);
    }

    private function assertRegionConversion($state, $country, $match, $expectedId, $expectedName)
    {
        $region = $this->getMockBuilder(Region::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['loadByCode', 'loadByName', 'getCollection', 'getId'])
            ->getMock();
        $region->method('getId')->willReturnCallback(function () use ($region) {
            return $region->getData('region_id');
        });
        $data = ['region_id' => 621, 'code' => '13', 'default_name' => 'Tokyo'];
        $region->expects($state === '' ? $this->never() : $this->once())
            ->method('loadByCode')->with($state, $country)
            ->willReturnCallback(function () use ($region, $match, $data) {
                return $match === 'code' ? $region->setData($data) : $region;
            });
        $region->expects($state === '' || $match === 'code' ? $this->never() : $this->once())
            ->method('loadByName')->with($state, $country)
            ->willReturnCallback(function () use ($region, $match, $data) {
                return $match === 'name' ? $region->setData($data) : $region;
            });
        $collection = $this->getMockBuilder(Collection::class)->disableOriginalConstructor()
            ->onlyMethods(['addCountryFilter', 'addFieldToFilter', 'setPageSize', 'getFirstItem'])->getMock();
        $collection->expects($expectedId !== null && $match === null ? $this->once() : $this->atMost(1))
            ->method('setPageSize')->with(1)->willReturnSelf();
        $filteredCountry = null;
        $filteredName = null;
        $collection->method('addCountryFilter')->willReturnCallback(function ($value) use (
            $collection,
            &$filteredCountry
        ) {
            $filteredCountry = $value;
            return $collection;
        });
        $collection->method('addFieldToFilter')->willReturnCallback(function (
            $field,
            $value
        ) use (
            $collection,
            &$filteredName
        ) {
            self::assertSame('name', $field);
            $filteredName = $value;
            return $collection;
        });
        $collection->expects($this->atMost(1))
            ->method('getFirstItem')->willReturnCallback(function () use (
                $region,
                $data,
                &$filteredCountry,
                &$filteredName
            ) {
                if ($filteredCountry === 'JP' && $filteredName === '東京都') {
                    $region->setData($data);
                }
                return $region;
            });
        $region->expects($match !== null || $state === '' || $country === '' ? $this->never() : $this->any())
            ->method('getCollection')->willReturn($collection);
        $regionFactory = $this->createStub(RegionFactory::class);
        $regionFactory->method('create')->willReturn($region);
        $addressFactory = $this->createStub(AddressInterfaceFactory::class);
        $addressFactory->method('create')->willReturn(
            new CustomerAddress(
                $this->createStub(ExtensionAttributesFactory::class),
                $this->createStub(AttributeValueFactory::class),
                $this->createStub(AddressMetadataInterface::class)
            )
        );
        $regionDataFactory = $this->createStub(RegionInterfaceFactory::class);
        $regionDataFactory->method('create')->willReturn(
            new CustomerRegion(
                $this->createStub(ExtensionAttributesFactory::class),
                $this->createStub(AttributeValueFactory::class)
            )
        );
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn(2);
        $metadata = $this->createStub(ProductMetadataInterface::class);
        $metadata->method('getEdition')->willReturn('Community');
        $helper = new Address(
            $addressFactory,
            $regionFactory,
            $regionDataFactory,
            $config,
            $this->createStub(Config::class),
            $metadata
        );
        $address = $helper->convertToMagentoEntity(new AmazonAddress([
            'country_code' => $country,
            'state' => $state,
            'first_name' => 'Test',
            'last_name' => 'Buyer',
            'city' => 'Meguro',
            'lines' => [1 => '1-8-1']
        ]));
        $result = $helper->convertToArray($address);
        self::assertSame($expectedId, $result['region_id']);
        self::assertSame($expectedId === null ? null : '13', $result['region_code']);
        self::assertSame($expectedName, $result['region']);
    }
}
