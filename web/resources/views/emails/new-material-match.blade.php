<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New ReMat AI match found</title>
</head>
<body style="margin:0; padding:0; background-color:#FAF7F0; color:#493F35; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FAF7F0; margin:0; padding:0;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:#FFFFFF; border:1px solid #E6DCC8; border-radius:16px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#355B3E; padding:28px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle" style="width:48px;">
                                        <div style="width:40px; height:40px; line-height:40px; text-align:center; border-radius:12px; background-color:#A3B18A; color:#253B29; font-size:18px; font-weight:700;">R</div>
                                    </td>
                                    <td valign="middle" style="padding-left:12px;">
                                        <div style="font-size:22px; font-weight:700; letter-spacing:-0.02em; color:#FFFFFF;">
                                            ReMat<span style="color:#D9C8A5;"> AI</span>
                                        </div>
                                        <div style="margin-top:4px; font-size:10px; font-weight:600; letter-spacing:0.18em; text-transform:uppercase; color:rgba(255,255,255,0.62);">
                                            Materials marketplace
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <div style="display:inline-block; padding:6px 12px; border-radius:999px; background-color:#E9EFE3; color:#355B3E; font-size:12px; font-weight:600;">
                                New match
                            </div>
                            <h1 style="margin:16px 0 8px; font-size:26px; line-height:1.25; color:#355B3E; font-weight:700;">
                                A material match is ready to review
                            </h1>
                            <p style="margin:0 0 24px; font-size:15px; line-height:1.6; color:#696558;">
                                ReMat AI found a surplus listing that is similar to a material requirement. Open the match to review both records and contact the other business.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:16px; background-color:#FAF7F0; border:1px solid #E6DCC8; border-radius:12px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <div style="font-size:11px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#78915D;">Listing</div>
                                        <div style="margin-top:8px; font-size:18px; font-weight:700; color:#493F35;">
                                            {{ $match->materialListing?->title ?? 'Material listing' }}
                                        </div>
                                        <div style="margin-top:6px; font-size:14px; color:#696558;">
                                            {{ $match->materialListing?->material_name }}
                                            @if ($match->materialListing?->businessProfile?->business_name)
                                                · {{ $match->materialListing->businessProfile->business_name }}
                                            @endif
                                        </div>
                                        <div style="margin-top:10px; font-size:13px; color:#817969;">
                                            @if ($match->materialListing?->quantity)
                                                {{ rtrim(rtrim(number_format((float) $match->materialListing->quantity, 3, '.', ''), '0'), '.') }}
                                                {{ $match->materialListing->unit }}
                                            @endif
                                            @if ($match->materialListing?->city)
                                                · {{ $match->materialListing->city }}
                                            @endif
                                            @if ($match->materialListing?->price_per_unit !== null)
                                                · {{ $match->materialListing->currency }} {{ number_format((float) $match->materialListing->price_per_unit, 2) }}
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px; background-color:#FAF7F0; border:1px solid #E6DCC8; border-radius:12px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <div style="font-size:11px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#78915D;">Requirement</div>
                                        <div style="margin-top:8px; font-size:18px; font-weight:700; color:#493F35;">
                                            {{ $match->materialRequirement?->title ?? 'Material requirement' }}
                                        </div>
                                        <div style="margin-top:6px; font-size:14px; color:#696558;">
                                            {{ $match->materialRequirement?->material_name }}
                                            @if ($match->materialRequirement?->businessProfile?->business_name)
                                                · {{ $match->materialRequirement->businessProfile->business_name }}
                                            @endif
                                        </div>
                                        <div style="margin-top:10px; font-size:13px; color:#817969;">
                                            @if ($match->materialRequirement?->quantity)
                                                {{ rtrim(rtrim(number_format((float) $match->materialRequirement->quantity, 3, '.', ''), '0'), '.') }}
                                                {{ $match->materialRequirement->unit }}
                                            @endif
                                            @if ($match->materialRequirement?->city)
                                                · {{ $match->materialRequirement->city }}
                                            @endif
                                            @if ($match->materialRequirement?->max_price_per_unit !== null)
                                                · Max {{ $match->materialRequirement->currency }} {{ number_format((float) $match->materialRequirement->max_price_per_unit, 2) }}
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            @if ($match->final_score !== null)
                                <p style="margin:0 0 24px; font-size:13px; color:#65744F;">
                                    Similarity score: {{ number_format((float) $match->final_score, 2) }}
                                </p>
                            @endif

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" bgcolor="#355B3E" style="border-radius:10px;">
                                        <a href="{{ route('matches.show', $match) }}" style="display:inline-block; padding:13px 22px; font-size:14px; font-weight:700; color:#FFFFFF; text-decoration:none;">
                                            View the match
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px 24px; border-top:1px solid #E6DCC8; background-color:#FAF7F0;">
                            <p style="margin:0; font-size:12px; line-height:1.6; color:#817969;">
                                Reuse. Remake. ReMat.<br>
                                This email was sent because a new match was created for your business on ReMat AI.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
