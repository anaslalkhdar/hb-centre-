<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class ApiFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'phone' => 'téléphone',
            'email' => 'e-mail',
            'gender' => 'genre',
            'birth_date' => 'date de naissance',
            'weight_kg' => 'poids',
            'height_cm' => 'taille',
            'sport' => 'sport',
            'level' => 'niveau',
            'club' => 'club',
            'goal' => 'objectif',
            'booking_source' => 'source de réservation',
            'medical_history' => 'antécédents',
            'current_injury' => 'blessure en cours',
            'clinical_notes' => 'notes cliniques',
            'athlete_id' => 'athlète',
            'practitioner_id' => 'praticien',
            'resource_id' => 'ressource',
            'starts_at' => 'début',
            'ends_at' => 'fin',
            'status' => 'statut',
            'notes' => 'notes',
            'technique_id' => 'technique',
            'treated_area' => 'zone traitée',
            'vas_before' => 'EVA avant',
            'vas_after' => 'EVA après',
            'performed_at' => 'date de la séance',
            'athlete_package_id' => 'forfait',
            'package_plan_id' => 'modèle de forfait',
            'price_paid_mad' => 'montant',
            'price_mad' => 'prix',
            'method' => 'mode de paiement',
            'paid_at' => 'date de paiement',
            'service_id' => 'service',
            'amount_mad' => 'montant',
            'password' => 'mot de passe',
            'role' => 'rôle',
            'specialty' => 'spécialité',
            'name' => 'nom',
            'code' => 'code',
            'one_time_password' => 'code d’authentification',
        ];
    }
}
