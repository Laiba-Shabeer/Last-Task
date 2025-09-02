<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSignature extends Model {
    protected $fillable = ['document_id','signed_by','signature_path','signed_at'];
    public function document(){ return $this->belongsTo(Document::class); }
    public function signer(){ return $this->belongsTo(User::class,'signed_by'); }
}
