<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

/** Audit entries are append-only: every Eloquent route to changing or deleting one is refused. */
class AuditLogBuilder extends Builder {
 private function refuse(): never { throw new LogicException('Audit log entries cannot be edited or deleted.'); }
 public function update(array $values){$this->refuse();}
 public function upsert(array $values,$uniqueBy,$update=null){$this->refuse();}
 public function updateOrInsert(array $attributes,$values=[]){$this->refuse();}
 public function increment($column,$amount=1,array $extra=[]){$this->refuse();}
 public function decrement($column,$amount=1,array $extra=[]){$this->refuse();}
 public function delete(){$this->refuse();}
 public function forceDelete(){$this->refuse();}
 public function truncate(){$this->refuse();}
}
