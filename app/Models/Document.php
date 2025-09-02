<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model {
    protected $fillable = ['owner_id','path','original_name','mime','size','version','status'];
    public function owner(){ return $this->belongsTo(User::class,'owner_id'); }
    public function signatures(){ return $this->hasMany(DocumentSignature::class); }
}
