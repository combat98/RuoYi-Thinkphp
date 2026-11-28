<?php
declare(strict_types=1);

namespace app\modules\generator\model;

use app\core\BaseModel;

class GenTableColumn extends BaseModel
{
    protected $name = 'gen_table_column';
    protected $pk = 'column_id';
}
