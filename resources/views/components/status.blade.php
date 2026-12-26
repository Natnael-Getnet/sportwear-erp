@props(['doc'])
<span @class(['badge',
    'bg-amber-100 text-amber-800' => $doc->docstatus === 0,
    'bg-green-100 text-green-800' => $doc->docstatus === 1,
    'bg-slate-200 text-slate-600' => $doc->docstatus === 2,
])>{{ $doc->status }}</span>
