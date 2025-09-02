<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\DocumentSignature;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function index(Request $r)
    {
        $docs = Document::where('owner_id', $r->user()->id)->paginate(12);
        return response()->json($docs);
    }

    public function store(Request $r)
    {
        $r->validate(['file'=>'required|file|mimes:pdf,jpeg,png,doc,docx|max:10240']);

        $file = $r->file('file');
        $path = $file->store('documents'); // storage/app/documents
        $doc = Document::create([
            'owner_id' => $r->user()->id,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'version' => 1,
            'status' => 'Draft'
        ]);

        return response()->json($doc, 201);
    }

    public function show(Document $document, Request $r)
    {
        // authorize: only owner or allowed user
        if ($document->owner_id !== $r->user()->id) {
            abort(403);
        }

        // Local storage URL
        $url = Storage::url($document->path);

        // If S3: use temporaryUrl
        // $url = Storage::disk('s3')->temporaryUrl($document->path, now()->addMinutes(15));

        return response()->json(array_merge($document->toArray(), ['url' => $url]));
    }

    public function uploadNewVersion(Request $r, Document $document)
    {
        $r->validate(['file'=>'required|file|mimes:pdf,jpeg,png,doc,docx|max:10240']);
        // save new file
        $file = $r->file('file');
        $path = $file->store('documents');
        $document->update([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'version' => $document->version + 1,
            'status' => 'Draft'
        ]);
        return response()->json($document);
    }

    // e-sign: accept a signature image (file or base64)
    public function sign(Request $r, Document $document)
    {
        $r->validate(['signature'=>'required']); // either file or base64 string

        // handle file upload
        if ($r->hasFile('signature')) {
            $sig = $r->file('signature');
            $sigPath = $sig->store('signatures');
        } else {
            // base64 string
            $data = $r->input('signature'); // data:image/png;base64,...
            if (Str::startsWith($data, 'data:')) {
                $parts = explode(',', $data);
                $meta = $parts[0]; $content = base64_decode($parts[1]);
                $ext = Str::contains($meta,'png') ? 'png' : 'jpg';
                $sigPath = 'signatures/' . uniqid() . '.' . $ext;
                Storage::put($sigPath, $content);
            } else abort(422,'Invalid signature format');
        }

        $sigRecord = DocumentSignature::create([
            'document_id' => $document->id,
            'signed_by' => $r->user()->id,
            'signature_path' => $sigPath,
            'signed_at' => now()
        ]);

        $document->update(['status' => 'Signed']);

        return response()->json(['message' => 'Document signed', 'signature' => $sigRecord]);
    }
}
