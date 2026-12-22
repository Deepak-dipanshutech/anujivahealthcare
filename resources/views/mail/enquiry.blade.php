<p>New {{ $enquiry->type === 'consultation' ? 'consultation request' : 'contact enquiry' }} from the website.</p>
<table cellpadding="6">
    <tr><td><strong>Name</strong></td><td>{{ $enquiry->name }}</td></tr>
    @if($enquiry->phone)<tr><td><strong>Phone</strong></td><td>{{ $enquiry->phone }}</td></tr>@endif
    @if($enquiry->email)<tr><td><strong>Email</strong></td><td>{{ $enquiry->email }}</td></tr>@endif
    @if($enquiry->subject)<tr><td><strong>Subject</strong></td><td>{{ $enquiry->subject }}</td></tr>@endif
    <tr><td valign="top"><strong>Message</strong></td><td>{!! nl2br(e($enquiry->message)) !!}</td></tr>
</table>
<p>Received {{ $enquiry->created_at->format('d M Y, h:i A') }}. Also saved under Contact messages in the admin panel.</p>
