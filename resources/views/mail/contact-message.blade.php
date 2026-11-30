{{-- E-mail en texte simple : rien n'y est interprété comme du HTML. --}}
Nouveau message reçu depuis le site.

Nom : {!! $contactMessage->name !!}
E-mail : {!! $contactMessage->email !!}
Téléphone : {!! $contactMessage->phone ?: 'Non indiqué' !!}
Profil : {!! $contactMessage->category->getLabel() !!}
Campus : {!! $contactMessage->campus?->name ?? 'Non indiqué' !!}
Moyen choisi : {!! $contactMessage->channel->getLabel() !!}
Objet : {!! $contactMessage->subject !!}

Message :
{!! $contactMessage->message !!}

--
Répondez à cet e-mail pour écrire au visiteur. Son adresse n'a pas été vérifiée.
Pour suivre ce message : {!! url('/admin/contact-messages/'.$contactMessage->getKey().'/edit') !!}
