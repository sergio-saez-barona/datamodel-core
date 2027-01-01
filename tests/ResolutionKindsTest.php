<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore\Tests;

use PHPUnit\Framework\TestCase;
use Ssaezba\DataModelCore\EFactoryRegistry;
use Ssaezba\DataModelCore\EResource;
use Ssaezba\DataModelCore\JSONDeserializer;
use Ssaezba\DataModelCore\JSONFileResolver;
use Ssaezba\DataModelCore\JSONSerializer;
use Ssaezba\DataModelCore\ReferenceResolutionException;
use Test\Kinds\Box;
use Test\Kinds\Catalog;
use Test\Kinds\KindsFactory;
use Test\Kinds\KindsJSONReader;
use Test\Kinds\KindsJSONWriter;
use Test\Kinds\LazyItem;
use Test\Kinds\Library;
use Test\Kinds\Product;
use Test\Kinds\RemoteItem;
use Test\Kinds\VolatileItem;

/**
 * Reference resolution kinds (lazy, volatile, remote) with the code generated for tests/Fixtures/kinds.cdml
 */
final class ResolutionKindsTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        // Loading the classes registers the factory, the reader and the writer of the package
        class_exists(KindsFactory::class);
        class_exists(KindsJSONReader::class);
        class_exists(KindsJSONWriter::class);
        EFactoryRegistry::getInstance()->unsetEResource();
        $this->dir = sys_get_temp_dir() . '/datamodel-core-tests-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*'));
        rmdir($this->dir);
    }

    private static function productJSON(string $eId, string $name = ''): string
    {
        return json_encode(['eType' => 'Test.Kinds/Product', 'eId' => $eId, 'name' => $name ?: $eId]);
    }

    private static function catalogJSON(string $eId, array $fields): string
    {
        return json_encode(['eType' => 'Test.Kinds/Catalog', 'eId' => $eId] + $fields);
    }

    private static function read(string $json, ?EResource $resource = null): \Ssaezba\DataModelCore\EClass
    {
        return JSONDeserializer::getInstance()->readInto($json, $resource ?? EResource::create(), false);
    }

    private function writeProductFile(string $file, string $eId, string $name): string
    {
        file_put_contents($this->dir . '/' . $file, self::productJSON($eId, $name));
        return 'file://' . $this->dir . '/' . $file;
    }

    private function remoteResource(): EResource
    {
        $resource = EResource::create();
        $resource->addToRemoteResolvers(JSONFileResolver::create(), 'FILE');
        return $resource;
    }

    public function testLazyReferenceIsResolvedWhenAnotherDocumentIsReadIntoTheSameResource(): void
    {
        $resource = EResource::create();
        $catalog = self::read(self::catalogJSON('c1', ['lazyOne' => 'p1']), $resource);
        self::assertInstanceOf(Catalog::class, $catalog);
        self::assertSame('p1', $catalog->getLazyOneRef());
        $product = self::read(self::productJSON('p1'), $resource);
        self::assertSame($product, $catalog->getLazyOne());
        // Resolved once: the next accesses do not look for it
        $resource->removeFromContents('p1');
        self::assertSame($product, $catalog->getLazyOne());
    }

    public function testLazyReferenceWithoutTargetFailsAndWorksAfterReadingIt(): void
    {
        $resource = EResource::create();
        $catalog = self::read(self::catalogJSON('c1', ['lazyOne' => 'p1']), $resource);
        try {
            $catalog->getLazyOne();
            self::fail('The reference has no target');
        } catch (ReferenceResolutionException $e) {
            self::assertStringContainsString("Unresolved reference 'p1' of 'c1'", $e->getMessage());
        }
        $product = self::read(self::productJSON('p1'), $resource);
        self::assertSame($product, $catalog->getLazyOne());
    }

    public function testLazyReferenceOfAnObjectOutsideAResourceFails(): void
    {
        $catalog = Catalog::create();
        $catalog->setLazyOneRef('p1');
        $this->expectException(ReferenceResolutionException::class);
        $this->expectExceptionMessage('is not in a resource');
        $catalog->getLazyOne();
    }

    public function testVolatileReferenceIsResolvedInEveryAccess(): void
    {
        $resource = EResource::create();
        $catalog = self::read(self::catalogJSON('c1', ['volatileOne' => 'p1']), $resource);
        $first = self::read(self::productJSON('p1', 'first'), $resource);
        self::assertSame($first, $catalog->getVolatileOne());
        // Another object with the same eId replaces it in the resource
        $resource->removeFromContents('p1');
        $second = Product::create();
        $second->setEId('p1');
        $resource->addToContents($second);
        self::assertSame($second, $catalog->getVolatileOne());
        // Without it the access fails
        $resource->removeFromContents('p1');
        $this->expectException(ReferenceResolutionException::class);
        $catalog->getVolatileOne();
    }

    public function testRemoteReferenceIsFetchedOnFirstAccessCachedAndRefreshed(): void
    {
        $uri = $this->writeProductFile('p.json', 'p1', 'first');
        $resource = $this->remoteResource();
        $catalog = self::read(self::catalogJSON('c1', ['remoteOne' => $uri]), $resource);
        self::assertSame($uri, $catalog->getRemoteOneRef());
        $first = $catalog->getRemoteOne();
        self::assertInstanceOf(Product::class, $first);
        self::assertSame('first', $first->getName());
        self::assertSame($uri, $resource->getRemoteURI($first));
        // The resource of the remote object knows its URI
        self::assertSame($uri, $first->getEResource()->getURI());
        // The access keeps the object even if the file changes
        $this->writeProductFile('p.json', 'p1', 'second');
        self::assertSame($first, $catalog->getRemoteOne());
        // Another reference to the same URI uses the cache
        self::assertSame($first, $resource->fetch($uri));
        // refresh loads it again
        $catalog->refreshRemoteOne();
        $second = $catalog->getRemoteOne();
        self::assertNotSame($first, $second);
        self::assertSame('second', $second->getName());
        self::assertSame($second, $resource->fetch($uri));
        // An error in refresh keeps the previous object
        unlink($this->dir . '/p.json');
        try {
            $catalog->refreshRemoteOne();
            self::fail('The file does not exist');
        } catch (ReferenceResolutionException $e) {
            self::assertStringContainsString("Cannot fetch '{$uri}'", $e->getMessage());
            self::assertSame($uri, $e->getURI());
        }
        self::assertSame($second, $catalog->getRemoteOne());
        self::assertSame($second, $resource->fetch($uri));
    }

    public function testFetchPreloadsTheRemoteResource(): void
    {
        $uri = $this->writeProductFile('p.json', 'p1', 'preloaded');
        $resource = $this->remoteResource();
        $catalog = self::read(self::catalogJSON('c1', ['remoteOne' => $uri]), $resource);
        $product = $resource->fetch($uri);
        unlink($this->dir . '/p.json');
        self::assertSame($product, $catalog->getRemoteOne());
    }

    public function testRemoteReferenceKeepsTheRegistryResource(): void
    {
        $uri = $this->writeProductFile('p.json', 'p1', 'first');
        $resource = $this->remoteResource();
        $catalog = self::read(self::catalogJSON('c1', ['remoteOne' => $uri]), $resource);
        EFactoryRegistry::getInstance()->setEResource($resource);
        $catalog->getRemoteOne();
        self::assertSame($resource, EFactoryRegistry::getInstance()->getEResource());
        self::assertCount(1, $resource->getContents());
    }

    public function testRemoteFragmentIsAnObjectOfTheDocument(): void
    {
        $library = Library::create();
        $library->setEId('k');
        $product = Product::create();
        $product->setEId('inner');
        $product->setName('inner');
        $library->addToProducts($product);
        $file = $this->dir . '/doc.json';
        file_put_contents($file, JSONSerializer::getInstance()->write($library));
        $remote = $this->remoteResource();
        self::assertSame('inner', $remote->fetch('file://' . $file . '#inner')->getName());
        self::assertInstanceOf(Library::class, $remote->fetch('file://' . $file));
        $this->expectExceptionMessage("no object 'missing' in the document");
        $remote->fetch('file://' . $file . '#missing');
    }

    public function testRemoteErrorsHaveTheUriAndTheReason(): void
    {
        $resource = $this->remoteResource();
        $cases = [
            'http://example.org/x.json' => "no resolver registered for scheme 'http'",
            'x.json' => 'relative URI and no base URI',
            'file://' . $this->dir . '/missing.json' => 'cannot read the file',
            'file://host/x.json' => "the host 'host'",
        ];
        file_put_contents($this->dir . '/bad.json', '{ not json');
        $cases['file://' . $this->dir . '/bad.json'] = 'Invalid JSON input';
        foreach ($cases as $uri => $reason) {
            try {
                $resource->fetch((string)$uri);
                self::fail("'{$uri}' should fail");
            } catch (ReferenceResolutionException $e) {
                self::assertStringContainsString("Cannot fetch '" . $uri . "'", $e->getMessage());
                self::assertStringContainsString($reason, $e->getMessage());
            }
        }
        // A failure caches nothing
        self::assertSame('', $resource->getRemoteURI(Product::create()));
    }

    public function testAnObjectWithoutUriCannotBeAssignedToARemoteReference(): void
    {
        $resource = $this->remoteResource();
        $catalog = Catalog::create();
        $resource->addToContents($catalog);
        $this->expectException(ReferenceResolutionException::class);
        $this->expectExceptionMessage('has no URI');
        $catalog->setRemoteOne(Product::create());
    }

    public function testAnObjectFetchedCanBeAssignedToARemoteReference(): void
    {
        $uri = $this->writeProductFile('p.json', 'p1', 'first');
        $resource = $this->remoteResource();
        $catalog = Catalog::create();
        $resource->addToContents($catalog);
        $product = $resource->fetch($uri);
        $catalog->setRemoteOne($product);
        self::assertSame($uri, $catalog->getRemoteOneRef());
        $catalog->addToRemoteList($product);
        $catalog->addToRemoteMap($product);
        self::assertSame([$uri], $catalog->getRemoteListRefs());
        self::assertSame(['first' => $uri], $catalog->getRemoteMapRefs());
    }

    public function testRelativeUrisAreResolvedAgainstTheUriOfTheResource(): void
    {
        $resource = EResource::create();
        $resource->setURI('http://a/b/c/d;p?q');
        $remote = $resource->getRemote();
        $examples = [
            'g:h' => 'g:h', 'g' => 'http://a/b/c/g', './g' => 'http://a/b/c/g', 'g/' => 'http://a/b/c/g/',
            '/g' => 'http://a/g', '//g' => 'http://g', '?y' => 'http://a/b/c/d;p?y', 'g?y' => 'http://a/b/c/g?y',
            '#s' => 'http://a/b/c/d;p?q#s', 'g#s' => 'http://a/b/c/g#s', 'g?y#s' => 'http://a/b/c/g?y#s',
            ';x' => 'http://a/b/c/;x', 'g;x' => 'http://a/b/c/g;x', '.' => 'http://a/b/c/', './' => 'http://a/b/c/',
            '..' => 'http://a/b/', '../' => 'http://a/b/', '../g' => 'http://a/b/g', '../..' => 'http://a/',
            '../../' => 'http://a/', '../../g' => 'http://a/g', '../../../g' => 'http://a/g', '/./g' => 'http://a/g',
            'g.' => 'http://a/b/c/g.', '.g' => 'http://a/b/c/.g', 'g/./h' => 'http://a/b/c/g/h', 'g/../h' => 'http://a/b/c/h',
            'http:g' => 'http:g',
        ];
        foreach ($examples as $reference => $expected) {
            self::assertSame($expected, $remote->resolveURI((string)$reference), "Resolving '{$reference}'");
        }
    }

    public function testRelativeReferenceIsFetchedFromTheDirectoryOfTheDocument(): void
    {
        $this->writeProductFile('p.json', 'p1', 'relative');
        $resource = $this->remoteResource();
        $resource->setURI('file://' . $this->dir . '/catalog.json');
        $catalog = self::read(self::catalogJSON('c1', ['remoteOne' => 'p.json']), $resource);
        self::assertSame('relative', $catalog->getRemoteOne()->getName());
        self::assertSame('file://' . $this->dir . '/p.json', $resource->getRemoteURI($catalog->getRemoteOne()));
    }

    public function testDeferredReferencesDoNotBreakTheSelfContainedRule(): void
    {
        $catalog = Catalog::create();
        $catalog->setEId('c1');
        $catalog->setLazyOneRef('p1');
        $catalog->setVolatileOneRef('p2');
        $catalog->setRemoteOneRef('file:///nowhere.json');
        $catalog->addToLazyListRef('p3');
        $catalog->addToVolatileMapRef('p4', 'four');
        $json = JSONSerializer::getInstance()->write($catalog);
        $data = json_decode($json, true);
        self::assertSame('p1', $data['lazyOne']);
        self::assertSame('p2', $data['volatileOne']);
        self::assertSame('file:///nowhere.json', $data['remoteOne']);
        self::assertSame(['p3'], $data['lazyList']);
        self::assertSame(['four' => 'p4'], $data['volatileMap']);
        // Nothing has been resolved: the object is not even in a resource
        self::assertNull($catalog->getEResource());
    }

    public function testANormalReferenceStillNeedsItsTargetInTheDocument(): void
    {
        $catalog = Catalog::create();
        $catalog->setEId('c1');
        $catalog->setNormal($product = Product::create());
        $product->setEId('p1');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("1 referenced object(s) are not in the serialized data: 'p1' (in 'normal')");
        JSONSerializer::getInstance()->write($catalog);
    }

    public function testANormalReferenceStillNeedsItsTargetWhenReading(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("referenced object(s) are not in the data: 'p1'");
        self::read(self::catalogJSON('c1', ['normal' => 'p1', 'lazyOne' => 'p2']));
    }

    public function testReadIntoAResourceResolvesImmediateReferencesToObjectsOfPreviousDocuments(): void
    {
        $resource = EResource::create();
        $product = self::read(self::productJSON('p1'), $resource);
        $catalog = self::read(self::catalogJSON('c1', ['normal' => 'p1']), $resource);
        self::assertSame($product, $catalog->getNormal());
        // A later document does not process again the objects of the previous ones
        self::read(self::productJSON('p2'), $resource);
        self::assertSame($product, $catalog->getNormal());
        self::assertSame(['p1', 'c1', 'p2'], array_keys($resource->getContents()));
    }

    public function testDuplicateEIdLeavesTheResourceAsItWas(): void
    {
        $resource = EResource::create();
        self::read(self::productJSON('p1'), $resource);
        $resource->setURI('file:///before.json');
        self::read(self::productJSON('p2'), $resource);
        try {
            JSONDeserializer::getInstance()->readInto(self::productJSON('p1'), $resource, false, 'file:///after.json');
            self::fail('Duplicated eId');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString("Duplicate eId 'p1'", $e->getMessage());
        }
        self::assertSame(['p1', 'p2'], array_keys($resource->getContents()));
        self::assertSame('file:///before.json', $resource->getURI());
    }

    public function testFailedReadIntoRemovesTheObjectsOfTheDocument(): void
    {
        $resource = EResource::create();
        self::read(self::productJSON('p1'), $resource);
        try {
            // A normal reference to a missing object
            self::read(self::catalogJSON('c1', ['normal' => 'missing']), $resource);
            self::fail('Unresolved reference');
        } catch (\RuntimeException) {
        }
        self::assertSame(['p1'], array_keys($resource->getContents()));
    }

    public function testCollectionsOfEveryKind(): void
    {
        $resource = $this->remoteResource();
        $uri1 = $this->writeProductFile('p1.json', 'r1', 'one');
        $uri2 = $this->writeProductFile('p2.json', 'r2', 'two');
        $catalog = self::read(self::catalogJSON('c1', [
            'lazyList' => ['l1', 'l2'],
            'lazyMap' => ['a' => 'l1'],
            'volatileList' => ['l1'],
            'volatileMap' => ['b' => 'l2'],
            'remoteList' => [$uri1, $uri2],
            'remoteMap' => ['x' => $uri2],
        ]), $resource);
        $l1 = self::read(self::productJSON('l1', 'l-one'), $resource);
        $l2 = self::read(self::productJSON('l2', 'l-two'), $resource);
        // Lazy: the objects added before the access are kept
        self::assertSame(['l1', 'l2'], $catalog->getLazyListRefs());
        $catalog->addToLazyList($extra = Product::create());
        self::assertSame([$l1, $l2, $extra], $catalog->getLazyList());
        self::assertSame([], $catalog->getLazyListRefs());
        self::assertSame($l1, $catalog->findInLazyMap('a'));
        // Volatile
        self::assertSame([$l1], $catalog->getVolatileList());
        self::assertSame($l2, $catalog->findInVolatileMap('b'));
        self::assertNull($catalog->findInVolatileMap('c'));
        $catalog->addToVolatileList($l2);
        self::assertSame([$l1, $l2], $catalog->getVolatileList());
        $catalog->removeFromVolatileList($l1);
        self::assertSame([1 => $l2], $catalog->getVolatileList());
        // Remote
        $remoteList = $catalog->getRemoteList();
        self::assertSame(['one', 'two'], array_map(fn($p) => $p->getName(), $remoteList));
        self::assertSame($remoteList[1], $catalog->findInRemoteMap('x'));
        $this->writeProductFile('p2.json', 'r2', 'two-again');
        $catalog->refreshRemoteList();
        self::assertSame(['one', 'two-again'], array_map(fn($p) => $p->getName(), $catalog->getRemoteList()));
        self::assertSame('two', $catalog->getRemoteMap()['x']->getName());
        $catalog->refreshRemoteMap();
        self::assertSame('two-again', $catalog->getRemoteMap()['x']->getName());
        // The lists of identifiers of the remote references are kept
        self::assertSame([$uri1, $uri2], $catalog->getRemoteListRefs());
    }

    public function testOwnerReferencesLinkTheOtherEndWhenTheyAreResolved(): void
    {
        $resource = $this->remoteResource();
        $file = $this->dir . '/box.json';
        $box = Box::create();
        $box->setEId('b1');
        file_put_contents($file, JSONSerializer::getInstance()->write($box));
        $uri = 'file://' . $file;
        $lazy = self::read(json_encode(['eType' => 'Test.Kinds/LazyItem', 'eId' => 'i1', 'box' => 'b1']), $resource);
        $volatile = self::read(json_encode(['eType' => 'Test.Kinds/VolatileItem', 'eId' => 'i2', 'box' => 'b1']), $resource);
        $remote = self::read(json_encode(['eType' => 'Test.Kinds/RemoteItem', 'eId' => 'i3', 'box' => $uri . '#b1']), $resource);
        self::assertInstanceOf(LazyItem::class, $lazy);
        self::assertInstanceOf(VolatileItem::class, $volatile);
        self::assertInstanceOf(RemoteItem::class, $remote);
        // The writer does not resolve anything
        self::assertSame('b1', json_decode(JSONSerializer::getInstance()->write($lazy), true)['box']);
        self::assertSame($uri . '#b1', json_decode(JSONSerializer::getInstance()->write($remote), true)['box']);
        // The other end is empty until the owner is resolved
        $localBox = self::read(json_encode(['eType' => 'Test.Kinds/Box', 'eId' => 'b1']), $resource);
        self::assertInstanceOf(Box::class, $localBox);
        self::assertNull($localBox->getLazyContent());
        self::assertSame($localBox, $lazy->getBox());
        self::assertSame($lazy, $localBox->getLazyContent());
        self::assertNull($localBox->getVolatileContent());
        self::assertSame($localBox, $volatile->getBox());
        self::assertSame($volatile, $localBox->getVolatileContent());
        $remoteBox = $remote->getBox();
        self::assertNotSame($localBox, $remoteBox);
        self::assertSame($remote, $remoteBox->getRemoteContent());
    }

    public function testDocumentsWithDeferredReferencesRoundTrip(): void
    {
        $document = self::catalogJSON('c1', [
            'lazyOne' => 'p1', 'volatileOne' => 'p2', 'remoteOne' => 'file:///x.json#p',
            'lazyList' => ['p1', 'p2'], 'volatileList' => ['p3'], 'remoteList' => ['file:///x.json#a', 'file:///y.json'],
            'lazyMap' => ['k' => 'p1'], 'volatileMap' => ['m' => 'p2'], 'remoteMap' => ['n' => 'file:///x.json#b'],
        ]);
        $catalog = JSONDeserializer::getInstance()->read($document, false);
        $written = json_decode(JSONSerializer::getInstance()->write($catalog), true);
        foreach (json_decode($document, true) as $field => $value) {
            self::assertSame($value, $written[$field], "Field '{$field}'");
        }
    }

    public function testReferenceValuesMustBeNonEmptyStrings(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Invalid reference value in 'lazyOne': string expected");
        self::read(self::catalogJSON('c1', ['lazyOne' => 5]));
    }
}
