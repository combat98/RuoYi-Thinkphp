<?php
declare(strict_types=1);

namespace app\modules\generator\model;

use app\infrastructure\database\BaseModel;

class GenTable extends BaseModel
{
    protected $name = 'gen_table';
    protected $pk = 'table_id';

    public function columns()
    {
        return $this->hasMany(GenTableColumn::class, 'table_id', 'table_id')->order('sort', 'asc');
    }
}
