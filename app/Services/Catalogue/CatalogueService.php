<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Catalogue;

use PDO;

final class CatalogueService
{
    private const PUBLIC_SCOPE = "p.status='active' AND c.active=1 AND (b.id IS NULL OR b.active=1)
        AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.active=1)";
    private const SELECT = "SELECT p.id,p.slug,p.title,p.description,p.sku,p.price,p.currency,p.status,
        c.id AS category_id,c.name AS category,b.id AS brand_id,b.name AS brand,
        (SELECT COALESCE(SUM(i.quantity-i.reserved_quantity),0) FROM inventory i
          JOIN product_variants v ON v.id=i.variant_id WHERE i.product_id=p.id AND v.active=1) AS available,
        (SELECT MIN(id) FROM product_images WHERE product_id=p.id) AS image_id
        FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id";

    public function __construct(private readonly PDO $pdo) {}

    public function taxonomy(bool $all = false): array
    {
        $where = $all ? '' : ' WHERE active=1';
        return ['categories'=>$this->pdo->query('SELECT id,name,slug,active FROM categories'.$where.' ORDER BY name')->fetchAll(PDO::FETCH_ASSOC),
            'brands'=>$this->pdo->query('SELECT id,name,slug,active FROM brands'.$where.' ORDER BY name')->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function saveTaxonomy(string $kind, array $data,?int $actor=null): ?int
    {
        if($actor!==null){
            $this->pdo->beginTransaction();
            try{
                $id=$this->saveTaxonomy($kind,$data);
                if($id!==null)$this->pdo->prepare('INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(:actor,:action,:type,:id)')->execute(['actor'=>$actor,'action'=>'admin.taxonomy_saved','type'=>$kind,'id'=>(string)$id]);
                $this->pdo->commit();return $id;
            }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
        }
        $table = match($kind) { 'category'=>'categories', 'brand'=>'brands', default=>throw new \InvalidArgumentException('Invalid taxonomy.') };
        $name = self::text($data,'name',120);
        $slug = self::slug($data['slug'] ?? null);
        $active = self::flag($data,'active',true);
        if (isset($data['id'])) {
            $id = self::id($data['id']);
            $q = $this->pdo->prepare("SELECT id FROM $table WHERE id=:id");
            $q->execute(['id'=>$id]);
            if ($q->fetchColumn() === false) return null;
            $this->pdo->prepare("UPDATE $table SET name=:name,slug=:slug,active=:active WHERE id=:id")
                ->execute(['name'=>$name,'slug'=>$slug,'active'=>$active,'id'=>$id]);
            return $id;
        }
        $this->pdo->prepare("INSERT INTO $table (name,slug,active) VALUES (:name,:slug,:active)")
            ->execute(['name'=>$name,'slug'=>$slug,'active'=>$active]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listing(array $filters, ?int $owner = null): array
    {
        $page = self::queryInt($filters,'page',1,1,100);
        $limit = self::queryInt($filters,'limit',20,1,50);
        $where = [$owner === null ? self::PUBLIC_SCOPE : 'p.seller_id=(SELECT id FROM sellers WHERE user_id=:owner)'];
        $params = $owner === null ? [] : ['owner'=>$owner];
        foreach (['category'=>'category_id','brand'=>'brand_id'] as $filter=>$col) {
            if (isset($filters[$filter]) && $filters[$filter] !== '') {
                $params[$filter] = self::queryInt($filters,$filter,0,1,PHP_INT_MAX);
                $where[] = "p.$col=:$filter";
            }
        }
        if (isset($filters['q']) && $filters['q'] !== '') {
            if (!is_string($filters['q']) || strlen($filters['q'])>120) throw new \InvalidArgumentException('Invalid search.');
            $needle = '%' . strtr(trim($filters['q']), ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
            $where[] = "(p.title LIKE :title ESCAPE '!' OR p.description LIKE :description ESCAPE '!')";
            $params['title']=$needle; $params['description']=$needle;
        }
        foreach (['min_price'=>'>=','max_price'=>'<='] as $key=>$sign) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $params[$key]=self::money($filters[$key]); $where[]="p.price $sign :$key";
            }
        }
        if (isset($params['min_price'],$params['max_price']) && (float)$params['min_price']>(float)$params['max_price'])
            throw new \InvalidArgumentException('Invalid price range.');
        if (($filters['in_stock'] ?? '') === '1') $where[] = 'EXISTS (SELECT 1 FROM inventory i JOIN product_variants v ON v.id=i.variant_id WHERE i.product_id=p.id AND v.active=1 AND i.quantity>i.reserved_quantity)';
        elseif (isset($filters['in_stock']) && !in_array($filters['in_stock'],['','0'],true)) throw new \InvalidArgumentException('Invalid stock filter.');
        $sort = match($filters['sort'] ?? 'newest') {
            'newest'=>'p.id DESC', 'price_asc'=>'p.price ASC,p.id ASC', 'price_desc'=>'p.price DESC,p.id ASC',
            'title'=>'p.title ASC,p.id ASC', default=>throw new \InvalidArgumentException('Invalid sort.'),
        };
        $conditions = ' WHERE ' . implode(' AND ',$where);
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id'.$conditions);
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $offset = ($page-1)*$limit;
        $list = $this->pdo->prepare(self::SELECT.$conditions." ORDER BY $sort LIMIT $limit OFFSET $offset");
        $list->execute($params);
        return ['items'=>$list->fetchAll(PDO::FETCH_ASSOC),'page'=>$page,'limit'=>$limit,'total'=>$total];
    }

    public function detail(int $id, ?int $owner=null): ?array
    {
        $scope=$owner===null?self::PUBLIC_SCOPE:'p.seller_id=(SELECT id FROM sellers WHERE user_id=:owner)';
        $q=$this->pdo->prepare(self::SELECT.' WHERE p.id=:id AND '.$scope);
        $params=['id'=>$id]; if ($owner!==null) $params['owner']=$owner;
        $q->execute($params); $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $q=$this->pdo->prepare('SELECT v.id,v.sku,v.label,v.attributes_json,v.price_delta,p.price+v.price_delta AS price,v.active,
            i.quantity-i.reserved_quantity AS available'.($owner!==null?',i.quantity,i.reserved_quantity':'').' FROM product_variants v JOIN products p ON p.id=v.product_id
            JOIN inventory i ON i.variant_id=v.id WHERE v.product_id=:id'.($owner===null?' AND v.active=1':'').' ORDER BY v.id');
        $q->execute(['id'=>$id]); $row['variants']=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach ($row['variants'] as &$v) { $v['attributes']=json_decode($v['attributes_json'],true,8,JSON_THROW_ON_ERROR); unset($v['attributes_json']); }
        unset($v);
        $q=$this->pdo->prepare('SELECT id,width,height FROM product_images WHERE product_id=:id ORDER BY id');
        $q->execute(['id'=>$id]); $row['images']=$q->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }

    public function saveProduct(int $owner,array $data): ?int
    {
        $values=['category'=>self::id($data['category_id']??null),'brand'=>isset($data['brand_id'])?self::id($data['brand_id']):null,
            'sku'=>self::sku($data['sku']??null),'slug'=>self::slug($data['slug']??null),'title'=>self::text($data,'title',160),
            'description'=>self::text($data,'description',4000),'price'=>self::money($data['price']??null),'status'=>$data['status']??'draft'];
        if (!in_array($values['status'],['draft','active','archived'],true)) throw new \InvalidArgumentException('Invalid status.');
        $this->pdo->beginTransaction();
        try {
            if(!$this->lockSeller($owner)){$this->pdo->rollBack();return null;}
            if (isset($data['id'])) {
                $id=self::id($data['id']);
                if (!$this->lockOwned($owner,$id)) {$this->pdo->rollBack();return null;}
                $values['id']=$id;
                $this->pdo->prepare('UPDATE products SET category_id=:category,brand_id=:brand,sku=:sku,slug=:slug,title=:title,description=:description,price=:price,status=:status WHERE id=:id')->execute($values);
            } else {
                $this->pdo->prepare('INSERT INTO sellers(user_id) VALUES(:owner) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)')->execute(['owner'=>$owner]);
                $q=$this->pdo->prepare('SELECT id FROM sellers WHERE user_id=:owner');$q->execute(['owner'=>$owner]);
                $values['seller']=$q->fetchColumn();
                $this->pdo->prepare('INSERT INTO products(seller_id,category_id,brand_id,sku,slug,title,description,price,status) VALUES(:seller,:category,:brand,:sku,:slug,:title,:description,:price,:status)')->execute($values);
                $id=(int)$this->pdo->lastInsertId();
            }
            $this->audit($owner,'catalogue.product_saved',$id);$this->pdo->commit();return $id;
        } catch (\Throwable $e) {if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function archive(int $owner,int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->lockOwned($owner,$id)) {$this->pdo->rollBack();return false;}
            $this->pdo->prepare("UPDATE products SET status='archived' WHERE id=:id")->execute(['id'=>$id]);
            $this->audit($owner,'catalogue.product_archived',$id);$this->pdo->commit();return true;
        } catch (\Throwable $e) {if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function saveVariant(int $owner,array $data): ?int
    {
        $product=self::id($data['product_id']??null);
        $attrs=$data['attributes']??[];
        if(!is_array($attrs)||count($attrs)>12 || ($attrs!==[]&&array_is_list($attrs))) throw new \InvalidArgumentException('Invalid attributes.');
        foreach($attrs as $k=>$v) if(!is_string($k)||strlen($k)>40||!is_string($v)||strlen($v)>80)throw new \InvalidArgumentException('Invalid attributes.');
        $values=['product'=>$product,'sku'=>self::sku($data['sku']??null),'label'=>self::text($data,'label',120),
            'attributes'=>json_encode((object)$attrs,JSON_THROW_ON_ERROR),'delta'=>self::money($data['price_delta']??'0.00'),'active'=>self::flag($data,'active',true)];
        $this->pdo->beginTransaction();
        try {
            if(!$this->lockOwned($owner,$product)){$this->pdo->rollBack();return null;}
            if(isset($data['id'])){
                $id=self::id($data['id']);$q=$this->pdo->prepare('SELECT id FROM product_variants WHERE id=:id AND product_id=:product');
                $q->execute(['id'=>$id,'product'=>$product]);if(!$q->fetchColumn()){$this->pdo->rollBack();return null;}
                $values['id']=$id;
                $this->pdo->prepare('UPDATE product_variants SET sku=:sku,label=:label,attributes_json=:attributes,price_delta=:delta,active=:active WHERE id=:id AND product_id=:product')->execute($values);
            }else{
                $q=$this->pdo->prepare('SELECT COUNT(*) FROM product_variants WHERE product_id=:product');$q->execute(['product'=>$product]);
                if((int)$q->fetchColumn()>=50)throw new \InvalidArgumentException('Variant limit reached.');
                $this->pdo->prepare('INSERT INTO product_variants(product_id,sku,label,attributes_json,price_delta,active) VALUES(:product,:sku,:label,:attributes,:delta,:active)')->execute($values);
                $id=(int)$this->pdo->lastInsertId();
                $this->pdo->prepare('INSERT INTO inventory(product_id,variant_id) VALUES(:product,:variant)')->execute(['product'=>$product,'variant'=>$id]);
            }
            $this->audit($owner,'catalogue.variant_saved',$product);$this->pdo->commit();return $id;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function setStock(int $owner,int $product,int $variant,mixed $quantity): bool
    {
        if(!is_int($quantity)||$quantity<0||$quantity>1000000)throw new \InvalidArgumentException('Invalid quantity.');
        $this->pdo->beginTransaction();
        try{
            if(!$this->lockOwned($owner,$product)){$this->pdo->rollBack();return false;}
            $q=$this->pdo->prepare('SELECT id,quantity,reserved_quantity FROM inventory WHERE product_id=:product AND variant_id=:variant FOR UPDATE');
            $q->execute(['product'=>$product,'variant'=>$variant]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if(!$row){$this->pdo->rollBack();return false;}
            if($quantity<(int)$row['reserved_quantity'])throw new \InvalidArgumentException('Quantity below reservation.');
            $this->pdo->prepare('UPDATE inventory SET quantity=:quantity WHERE id=:id')->execute(['quantity'=>$quantity,'id'=>$row['id']]);
            $this->pdo->prepare("INSERT INTO inventory_movements(inventory_id,actor_user_id,quantity_before,quantity_after,reason)
                VALUES(:id,:actor,:before,:after,'seller_adjustment')")->execute(['id'=>$row['id'],'actor'=>$owner,'before'=>$row['quantity'],'after'=>$quantity]);
            $this->audit($owner,'catalogue.stock_updated',$product);$this->pdo->commit();return true;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function addImage(int $owner,int $product,string $bytes,string $type): ?int
    {
        if(strlen($bytes)>524288 || $bytes==='')throw new \InvalidArgumentException('Image must be 1–524288 bytes.');
        $info=@getimagesizefromstring($bytes);
        if(!$info || !in_array($type,['image/png','image/jpeg'],true)||$info['mime']!==$type||$info[0]<1||$info[1]<1||$info[0]>2048||$info[1]>2048)
            throw new \InvalidArgumentException('Only bounded JPEG or PNG images are accepted.');
        $this->pdo->beginTransaction();
        try{
            if(!$this->lockOwned($owner,$product)){$this->pdo->rollBack();return null;}
            $q=$this->pdo->prepare('SELECT COUNT(*) FROM product_images WHERE product_id=:id');$q->execute(['id'=>$product]);
            if((int)$q->fetchColumn()>=6)throw new \InvalidArgumentException('Image limit reached.');
            $q=$this->pdo->prepare('INSERT INTO product_images(product_id,content_type,image_bytes,width,height) VALUES(:product,:type,:bytes,:width,:height)');
            $q->execute(['product'=>$product,'type'=>$type,'bytes'=>$bytes,'width'=>$info[0],'height'=>$info[1]]);
            $id=(int)$this->pdo->lastInsertId();$this->audit($owner,'catalogue.image_added',$product);$this->pdo->commit();return $id;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function image(int $id,?int $owner=null): ?array
    {
        $scope=$owner===null?self::PUBLIC_SCOPE:'p.seller_id=(SELECT id FROM sellers WHERE user_id=:owner)';
        $q=$this->pdo->prepare('SELECT im.content_type,im.image_bytes FROM product_images im JOIN products p ON p.id=im.product_id
            JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE im.id=:id AND '.$scope);
        $values=['id'=>$id];if($owner!==null)$values['owner']=$owner;$q->execute($values);
        return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }

    public function deleteImage(int $owner,int $product,int $image): bool
    {
        $this->pdo->beginTransaction();
        try{
            if(!$this->lockOwned($owner,$product)){$this->pdo->rollBack();return false;}
            $q=$this->pdo->prepare('DELETE FROM product_images WHERE product_id=:product AND id=:id');
            $q->execute(['product'=>$product,'id'=>$image]);$ok=$q->rowCount()===1;
            if($ok)$this->audit($owner,'catalogue.image_deleted',$product);
            $this->pdo->commit();return $ok;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    private function lockSeller(int $owner):bool{
        $q=$this->pdo->prepare('SELECT id FROM users WHERE id=:id FOR UPDATE');$q->execute(['id'=>$owner]);
        return $q->fetchColumn()!==false&&(new \MaloyVCommerce\Services\Auth\PermissionService($this->pdo))->allows($owner,'catalogue.manage.own');
    }
    private function lockOwned(int $owner,int $id): bool
    {
        if(!$this->lockSeller($owner))return false;
        $q=$this->pdo->prepare('SELECT p.id FROM products p JOIN sellers s ON s.id=p.seller_id WHERE p.id=:id AND s.user_id=:owner FOR UPDATE');
        $q->execute(['id'=>$id,'owner'=>$owner]);return $q->fetchColumn()!==false;
    }
    private function audit(int $owner,string $action,int $id): void
    {
        $this->pdo->prepare("INSERT INTO audit_logs(actor_user_id,action,object_type,object_id) VALUES(:owner,:action,'product',:id)")
            ->execute(['owner'=>$owner,'action'=>$action,'id'=>(string)$id]);
    }
    public static function id(mixed $v): int
    {
        if(!is_int($v)||$v<1)throw new \InvalidArgumentException('Invalid ID.');return $v;
    }
    public static function queryInt(array $a,string $k,int $default,int $min,int $max): int
    {
        $v=$a[$k]??(string)$default;
        if(!is_string($v)||!preg_match('/\A[0-9]{1,19}\z/',$v)||filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]])===false)
            throw new \InvalidArgumentException('Invalid '.$k.'.');
        return (int)$v;
    }
    private static function text(array $d,string $k,int $max): string
    {
        $v=$d[$k]??null;if(!is_string($v)||trim($v)===''||strlen($v)>$max||str_contains($v,"\0"))throw new \InvalidArgumentException('Invalid '.$k.'.');return trim($v);
    }
    private static function slug(mixed $v): string
    {
        if(!is_string($v)||strlen($v)>120||!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$v))throw new \InvalidArgumentException('Invalid slug.');return $v;
    }
    private static function sku(mixed $v): string
    {
        if(!is_string($v)||!preg_match('/\A[A-Z0-9][A-Z0-9-]{0,63}\z/',$v))throw new \InvalidArgumentException('Invalid SKU.');return $v;
    }
    private static function money(mixed $v): string
    {
        if(!is_string($v)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?\z/',$v))throw new \InvalidArgumentException('Invalid price.');return $v;
    }
    private static function flag(array $d,string $key,bool $default): int
    {
        $v=$d[$key]??$default;if(!is_bool($v))throw new \InvalidArgumentException('Invalid '.$key.'.');return (int)$v;
    }
}
