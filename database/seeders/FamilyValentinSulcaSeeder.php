<?php

namespace Database\Seeders;

use App\Models\EventParticipant;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\AccessCodeService;
use App\Services\EventService;
use App\Services\FamilyTreeService;
use App\Services\GiftDrawService;
use App\Services\ParticipantService;
use App\Services\RelationshipResolverService;
use App\Services\RelationshipService;
use App\Services\SecretMessageService;
use App\Services\WishlistService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FamilyValentinSulcaSeeder extends Seeder
{
    /**
     * Seed the official family "Familia Valentín Sulca" with the 8 siblings,
     * their spouses, children and grandchildren, genealogical relationships,
     * Christmas event, access codes, wishlists, and Secret Santa draw.
     */
    public function run(): void
    {
        $relationshipService = app(RelationshipService::class);
        $relationshipResolverService = app(RelationshipResolverService::class);
        $familyTreeService = app(FamilyTreeService::class);
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $accessCodeService = app(AccessCodeService::class);
        $wishlistService = app(WishlistService::class);
        $giftDrawService = app(GiftDrawService::class);
        $secretMessageService = app(SecretMessageService::class);

        // Remove previous family data if re-seeding
        Family::withTrashed()->where('slug', 'familia-valentin-sulca')->forceDelete();

        $family = Family::create([
            'name' => 'Familia Valentín Sulca',
            'slug' => 'familia-valentin-sulca',
            'description' => 'Espacio oficial privado de la Familia Valentín Sulca para gestionar nuestro árbol genealógico, eventos navideños e intercambios de Amigo Secreto.',
            'settings' => [
                'theme' => 'festive-red-gold',
                'allow_minor_participation' => true,
                'is_demo' => false,
            ],
            'timezone' => 'America/Lima',
            'currency' => 'PEN',
            'status' => 'active',
        ]);

        // ==========================================
        // USUARIOS ADMINISTRADORES
        // ==========================================
        $adminAlbertson = User::updateOrCreate(
            ['email' => 'albertson.valentin@familia.pe'],
            [
                'name' => 'Albertson David Valentín Sulca (Admin)',
                'phone' => '+51987654321',
                'is_super_admin' => true,
                'current_family_id' => $family->id,
                'password' => Hash::make('Navidad2026!'),
                'email_verified_at' => now(),
            ]
        );

        $adminGeneral = User::updateOrCreate(
            ['email' => 'admin@valentinsulca.pe'],
            [
                'name' => 'Albertson David Valentín Sulca (Admin)',
                'phone' => '+51987654321',
                'is_super_admin' => true,
                'current_family_id' => $family->id,
                'password' => Hash::make('Navidad2026!'),
                'email_verified_at' => now(),
            ]
        );

        $adminAlt = User::updateOrCreate(
            ['email' => 'admin@valentin-sulca.pe'],
            [
                'name' => 'Albertson David Valentín Sulca (Admin)',
                'phone' => '+51987654321',
                'is_super_admin' => true,
                'current_family_id' => $family->id,
                'password' => Hash::make('Navidad2026!'),
                'email_verified_at' => now(),
            ]
        );

        $family->users()->syncWithPivotValues([$adminAlbertson->id, $adminGeneral->id, $adminAlt->id], [
            'role' => 'owner',
            'permissions' => json_encode(['*']),
        ]);

        // ==========================================
        // INTEGRANTES DE LA FAMILIA
        // ==========================================

        // --- HERMANO 1: CARMEN ROSA ANGELA VALENTIN SULCA ---
        $carmen = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Carmen Rosa Angela',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Carmen Rosa',
            'gender' => 'female',
            'birth_date' => '1968-07-15',
            'email' => 'carmen.valentin@familia.pe',
            'phone' => '+51981001001',
            'bio' => 'Hermana 1, pilar fundamental y organizadora entusiasta de la familia.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $oscarRoman = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Oscar',
            'last_name' => 'Román Barrios',
            'nickname' => 'Oscar',
            'gender' => 'male',
            'birth_date' => '1966-10-20',
            'email' => 'oscar.roman@familia.pe',
            'phone' => '+51981001002',
            'bio' => 'Esposo de Carmen Rosa Angela.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $oscarJr = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Oscar Junior',
            'last_name' => 'Román Valentín',
            'nickname' => 'Oscar Jr.',
            'gender' => 'male',
            'birth_date' => '1993-04-12',
            'email' => 'oscarjr.roman@familia.pe',
            'phone' => '+51981001003',
            'bio' => 'Hijo de Carmen Rosa Angela y Oscar Román, esposo de Yuli y padre de Cañetana.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $yuli = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Yuli',
            'last_name' => 'Espinosa',
            'nickname' => 'Yuli',
            'gender' => 'female',
            'birth_date' => '1995-09-08',
            'email' => 'yuli.espinosa@familia.pe',
            'phone' => '+51981001004',
            'bio' => 'Esposa de Oscar Junior y madre de Cañetana.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $canetana = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Cañetana',
            'last_name' => 'Román Espinosa',
            'nickname' => 'Cañetana',
            'gender' => 'female',
            'birth_date' => '2022-03-15',
            'email' => 'canetana.roman@familia.pe',
            'phone' => null,
            'bio' => 'Hija de Oscar Junior y Yuli, nieta consentida de Carmen y Oscar.',
            'is_minor' => true,
            'guardian_member_id' => $oscarJr->id,
            'generation_level' => 2,
            'status' => 'active',
        ]);

        $jeferson = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Jeferson Angel',
            'last_name' => 'Román Valentín',
            'nickname' => 'Jeferson',
            'gender' => 'male',
            'birth_date' => '1998-11-25',
            'email' => 'jeferson.roman@familia.pe',
            'phone' => '+51981001005',
            'bio' => 'Hijo de Carmen Rosa Angela y Oscar Román.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $sandi = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Sandi',
            'last_name' => 'Román Valentín',
            'nickname' => 'Sandi',
            'gender' => 'female',
            'birth_date' => '2001-06-18',
            'email' => 'sandi.roman@familia.pe',
            'phone' => '+51981001006',
            'bio' => 'Hija de Carmen Rosa Angela y Oscar Román.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 2: ELIZABET VALENTIN SULCA ---
        $elizabet = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Elizabet',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Eli',
            'gender' => 'female',
            'birth_date' => '1970-05-22',
            'email' => 'elizabet.valentin@familia.pe',
            'phone' => '+51982002001',
            'bio' => 'Hermana 2, alegre y siempre dispuesta a compartir en familia.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $eduardo = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Eduardo Jeampiere',
            'last_name' => 'Saavedra Valentín',
            'nickname' => 'Eduardo',
            'gender' => 'male',
            'birth_date' => '1996-08-14',
            'email' => 'eduardo.saavedra@familia.pe',
            'phone' => '+51982002002',
            'bio' => 'Hijo mayor de Elizabet.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $henndy = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Henndy Joel',
            'last_name' => 'Saavedra Valentín',
            'nickname' => 'Henndy',
            'gender' => 'male',
            'birth_date' => '2000-12-05',
            'email' => 'henndy.saavedra@familia.pe',
            'phone' => '+51982002003',
            'bio' => 'Hijo de Elizabet.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 3: DAVID TOMAS VALENTIN SULCA ---
        $davidTomas = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'David Tomás',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'David Tomás',
            'gender' => 'male',
            'birth_date' => '1972-12-29',
            'email' => 'david.valentin@familia.pe',
            'phone' => '+51983003001',
            'bio' => 'Hermano 3, amante de las reuniones familiares y las buenas anécdotas.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $mary = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Mary',
            'last_name' => 'Olivera Magno',
            'nickname' => 'Mary',
            'gender' => 'female',
            'birth_date' => '1975-03-18',
            'email' => 'mary.olivera@familia.pe',
            'phone' => '+51983003002',
            'bio' => 'Esposa de David Tomás.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $davidJesus = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'David Jesús',
            'last_name' => 'Valentín Magno',
            'nickname' => 'David Jesús',
            'gender' => 'male',
            'birth_date' => '1999-07-20',
            'email' => 'davidjesus.valentin@familia.pe',
            'phone' => '+51983003003',
            'bio' => 'Hijo de David Tomás y Mary.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $diegoValentin = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Diego',
            'last_name' => 'Valentín Magno',
            'nickname' => 'Dieguito',
            'gender' => 'male',
            'birth_date' => '2004-02-10',
            'email' => 'diego.valentin@familia.pe',
            'phone' => '+51983003004',
            'bio' => 'Hijo de David Tomás y Mary.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 4: AMELIA JULIA VALENTIN SULCA ---
        $amelia = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Amelia Julia',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Amelia',
            'gender' => 'female',
            'birth_date' => '1975-01-17',
            'email' => 'amelia.valentin@familia.pe',
            'phone' => '+51984004001',
            'bio' => 'Hermana 4, creativa y muy dedicada a sus hijas.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $sharit = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Sharit Luana',
            'last_name' => 'Popayán Valentín',
            'nickname' => 'Sharit',
            'gender' => 'female',
            'birth_date' => '2007-09-04',
            'email' => 'sharit.popayan@familia.pe',
            'phone' => '+51984004002',
            'bio' => 'Hija de Amelia Julia.',
            'is_minor' => false,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $astrid = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Astrid Ariana',
            'last_name' => 'Popayán Valentín',
            'nickname' => 'Astrid',
            'gender' => 'female',
            'birth_date' => '2012-11-19',
            'email' => 'astrid.popayan@familia.pe',
            'phone' => '+51984004003',
            'bio' => 'Hija menor de Amelia Julia.',
            'is_minor' => true,
            'guardian_member_id' => $amelia->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 5: MEY MARGARITA VALENTIN SULCA ---
        $mey = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Mey Margarita',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Mey',
            'gender' => 'female',
            'birth_date' => '1977-09-08',
            'email' => 'mey.valentin@familia.pe',
            'phone' => '+51985005001',
            'bio' => 'Hermana 5, llena de energía, amor y cariño para toda la familia.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $sebastian = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Sebastián David',
            'last_name' => 'Suna Valentín',
            'nickname' => 'Sebas',
            'gender' => 'male',
            'birth_date' => '2009-06-24',
            'email' => 'sebastian.suna@familia.pe',
            'phone' => '+51985005002',
            'bio' => 'Hijo de Mey Margarita.',
            'is_minor' => true,
            'guardian_member_id' => $mey->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $lucca = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Lucca',
            'last_name' => 'Valentín',
            'nickname' => 'Lucca',
            'gender' => 'male',
            'birth_date' => '2016-10-12',
            'email' => 'lucca.valentin@familia.pe',
            'phone' => null,
            'bio' => 'Hijo de Mey Margarita, alegre y travieso.',
            'is_minor' => true,
            'guardian_member_id' => $mey->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 6: MALENA CONNIE VALENTIN SULCA ---
        $malena = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Malena Connie',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Malena',
            'gender' => 'female',
            'birth_date' => '1980-04-03',
            'email' => 'malena.valentin@familia.pe',
            'phone' => '+51986006001',
            'bio' => 'Hermana 6, entusiasta y animadora oficial de los brindis navideños.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $jordano = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Jordano',
            'last_name' => 'Aguilar',
            'nickname' => 'Jordano',
            'gender' => 'male',
            'birth_date' => '1978-08-16',
            'email' => 'jordano.aguilar@familia.pe',
            'phone' => '+51986006002',
            'bio' => 'Esposo de Malena Connie.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $zamira = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Zamira',
            'last_name' => 'Aguilar Valentín',
            'nickname' => 'Zamira',
            'gender' => 'female',
            'birth_date' => '2015-05-30',
            'email' => 'zamira.aguilar@familia.pe',
            'phone' => null,
            'bio' => 'Hija de Malena Connie y Jordano Aguilar.',
            'is_minor' => true,
            'guardian_member_id' => $malena->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 7: ALBERTSON DAVID VALENTIN SULCA ---
        $albertson = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Albertson David',
            'last_name' => 'Valentín Sulca',
            'dni' => '45957887',
            'nickname' => 'Albert',
            'gender' => 'male',
            'birth_date' => '1982-10-14',
            'email' => 'albertson.valentin@familia.pe',
            'phone' => '+51987654321',
            'bio' => 'Hermano 7, Administrador principal del portal navideño y gestor de la familia.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $ceci = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Ceci',
            'last_name' => 'Sandoval Rojas',
            'nickname' => 'Ceci',
            'gender' => 'female',
            'birth_date' => '1985-02-28',
            'email' => 'ceci.sandoval@familia.pe',
            'phone' => '+51987007002',
            'bio' => 'Esposa de Albertson David.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $daniel = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Daniel Albert',
            'last_name' => 'Valentín Sandoval',
            'nickname' => 'Daniel',
            'gender' => 'male',
            'birth_date' => '2014-07-09',
            'email' => 'daniel.valentin@familia.pe',
            'phone' => null,
            'bio' => 'Hijo de Albertson David y Ceci.',
            'is_minor' => true,
            'guardian_member_id' => $albertson->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $samuel = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Samuel Albert',
            'last_name' => 'Valentín Sandoval',
            'nickname' => 'Samuel',
            'gender' => 'male',
            'birth_date' => '2018-12-01',
            'email' => 'samuel.valentin@familia.pe',
            'phone' => null,
            'bio' => 'Hijo de Albertson David y Ceci.',
            'is_minor' => true,
            'guardian_member_id' => $albertson->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // --- HERMANO 8: SOLEDAD VALENTIN SULCA ---
        $soledad = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Soledad',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Sole',
            'gender' => 'female',
            'birth_date' => '1985-11-20',
            'email' => 'soledad.valentin@familia.pe',
            'phone' => '+51988008001',
            'bio' => 'Hermana 8, cariñosa y protectora de sus pequeños.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $mayer = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Mayer',
            'last_name' => 'Agip Segarra',
            'nickname' => 'Mayer',
            'gender' => 'male',
            'birth_date' => '1983-06-11',
            'email' => 'mayer.agip@familia.pe',
            'phone' => '+51988008002',
            'bio' => 'Esposo de Soledad.',
            'is_minor' => false,
            'generation_level' => 0,
            'status' => 'active',
        ]);

        $jeremy = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Jeremy',
            'last_name' => 'Agip Valentín',
            'nickname' => 'Jeremy',
            'gender' => 'male',
            'birth_date' => '2013-03-22',
            'email' => 'jeremy.agip@familia.pe',
            'phone' => null,
            'bio' => 'Hijo de Soledad y Mayer.',
            'is_minor' => true,
            'guardian_member_id' => $soledad->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        $miniPaulina = FamilyMember::create([
            'family_id' => $family->id,
            'first_name' => 'Mini Paulina',
            'last_name' => 'Agip Valentín',
            'nickname' => 'Paulina',
            'gender' => 'female',
            'birth_date' => '2021-08-15',
            'email' => 'minipaulina.agip@familia.pe',
            'phone' => null,
            'bio' => 'Hija de Soledad y Mayer, la consentida de la casa.',
            'is_minor' => true,
            'guardian_member_id' => $soledad->id,
            'generation_level' => 1,
            'status' => 'active',
        ]);

        // ==========================================
        // VÍNCULOS DE PARENTESCO DIRECTOS
        // ==========================================

        // 1. Hermanos Valentín Sulca (los 8 hermanos entre sí)
        $siblingsGroup = [
            $carmen,
            $elizabet,
            $davidTomas,
            $amelia,
            $mey,
            $malena,
            $albertson,
            $soledad,
        ];

        $siblingCount = count($siblingsGroup);
        for ($i = 0; $i < $siblingCount; $i++) {
            for ($j = $i + 1; $j < $siblingCount; $j++) {
                $relationshipService->createBidirectionalRelationship(
                    $family,
                    $siblingsGroup[$i],
                    $siblingsGroup[$j],
                    RelationshipService::TYPE_SIBLING
                );
            }
        }

        // 2. Matrimonios y Parejas
        $relationshipService->createBidirectionalRelationship($family, $carmen, $oscarRoman, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $oscarJr, $yuli, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $davidTomas, $mary, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $malena, $jordano, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $albertson, $ceci, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $soledad, $mayer, RelationshipService::TYPE_SPOUSE);

        // 3. Progenitor - Hijos
        // Hijos de Carmen y Oscar Román
        foreach ([$oscarJr, $jeferson, $sandi] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $carmen, $child, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $oscarRoman, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $oscarJr, $jeferson, RelationshipService::TYPE_SIBLING);
        $relationshipService->createBidirectionalRelationship($family, $oscarJr, $sandi, RelationshipService::TYPE_SIBLING);
        $relationshipService->createBidirectionalRelationship($family, $jeferson, $sandi, RelationshipService::TYPE_SIBLING);

        // Hija de Oscar Junior y Yuli (Nieto de Carmen y Oscar)
        $relationshipService->createBidirectionalRelationship($family, $oscarJr, $canetana, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $yuli, $canetana, RelationshipService::TYPE_PARENT);

        // Hijos de Elizabet
        foreach ([$eduardo, $henndy] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $elizabet, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $eduardo, $henndy, RelationshipService::TYPE_SIBLING);

        // Hijos de David Tomás y Mary
        foreach ([$davidJesus, $diegoValentin] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $davidTomas, $child, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $mary, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $davidJesus, $diegoValentin, RelationshipService::TYPE_SIBLING);

        // Hijas de Amelia Julia
        foreach ([$sharit, $astrid] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $amelia, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $sharit, $astrid, RelationshipService::TYPE_SIBLING);

        // Hijos de Mey Margarita
        foreach ([$sebastian, $lucca] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $mey, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $sebastian, $lucca, RelationshipService::TYPE_SIBLING);

        // Hija de Malena y Jordano
        $relationshipService->createBidirectionalRelationship($family, $malena, $zamira, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $jordano, $zamira, RelationshipService::TYPE_PARENT);

        // Hijos de Albertson y Ceci
        foreach ([$daniel, $samuel] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $albertson, $child, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $ceci, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $daniel, $samuel, RelationshipService::TYPE_SIBLING);

        // Hijos de Soledad y Mayer
        foreach ([$jeremy, $miniPaulina] as $child) {
            $relationshipService->createBidirectionalRelationship($family, $soledad, $child, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $mayer, $child, RelationshipService::TYPE_PARENT);
        }
        $relationshipService->createBidirectionalRelationship($family, $jeremy, $miniPaulina, RelationshipService::TYPE_SIBLING);

        // 4. Inferir y persistir parentescos derivados (abuelos-nietos, tíos-sobrinos, primos)
        $relationshipResolverService->resolveFamilyRelationships($family, true);

        // 5. Auto-distribuir coordenadas visuales del árbol genealógico
        $familyTreeService->autoLayoutTree($family);

        // ==========================================
        // EVENTO NAVIDEÑO OFICIAL
        // ==========================================
        $event = $eventService->createEvent(
            family: $family,
            data: [
                'name' => 'Gran Intercambio Navideño Valentín Sulca 2026',
                'slug' => 'gran-intercambio-navideno-valentin-sulca-2026',
                'event_type' => 'christmas',
                'description' => 'Celebración anual de Nochebuena e intercambio de regalos de la Familia Valentín Sulca. Revisa la lista de deseos de tu Amigo Secreto en el portal.',
                'celebration_date' => '2026-12-24 21:00:00',
                'opens_at' => now()->subDays(5),
                'registration_deadline' => '2026-12-20 23:59:59',
                'timezone' => 'America/Lima',
                'min_budget' => 50.00,
                'max_budget' => 150.00,
                'recommended_budget' => 100.00,
                'currency' => 'PEN',
                'budget_comments' => 'Presupuesto referencial entre S/ 50.00 y S/ 150.00 Soles Peruanos. ¡Lo principal es el amor y la unión familiar!',
                'max_participants' => 60,
                'status' => EventService::STATUS_READY,
                'restriction_settings' => [
                    'forbid_parent_child' => true,
                    'forbid_siblings' => false,
                    'forbid_spouses' => false,
                    'forbid_grandparent_grandchild' => false,
                    'forbid_uncle_nephew' => false,
                    'forbid_cousins' => false,
                ],
                'reveal_settings' => [
                    'enable_countdown' => true,
                    'allow_secret_messages' => true,
                    'show_wishlist_on_reveal' => true,
                ],
            ],
            userId: $adminAlbertson->id
        );

        $allMembers = [
            $carmen,
            $oscarRoman,
            $oscarJr,
            $yuli,
            $canetana,
            $jeferson,
            $sandi,
            $elizabet,
            $eduardo,
            $henndy,
            $davidTomas,
            $mary,
            $davidJesus,
            $diegoValentin,
            $amelia,
            $sharit,
            $astrid,
            $mey,
            $sebastian,
            $lucca,
            $malena,
            $jordano,
            $zamira,
            $albertson,
            $ceci,
            $daniel,
            $samuel,
            $soledad,
            $mayer,
            $jeremy,
            $miniPaulina,
        ];

        // Listas de deseos personalizadas para los integrantes
        $sampleWishes = [
            $carmen->id => [
                ['name' => 'Juego de sábanas de algodón 200 hilos', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 120.00, 'comments' => 'Color claro o crema.'],
                ['name' => 'Perfume floral suave', 'priority' => WishlistService::PRIORITY_MEDIUM, 'estimated_price' => 90.00, 'comments' => 'Aroma a jazmín o lavanda.'],
            ],
            $oscarRoman->id => [
                ['name' => 'Billetera de cuero genuino', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 85.00, 'comments' => 'Color marrón o negro.'],
                ['name' => 'Camisa casual manga corta talla L', 'priority' => WishlistService::PRIORITY_MEDIUM, 'estimated_price' => 95.00, 'comments' => 'Tonos azul o celeste.'],
            ],
            $oscarJr->id => [
                ['name' => 'Audífonos inalámbricos Bluetooth', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 130.00, 'comments' => 'Con buen aislamiento acústico.'],
            ],
            $yuli->id => [
                ['name' => 'Set de cremas y cuidado personal', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 100.00, 'comments' => 'Línea hidratante.'],
            ],
            $canetana->id => [
                ['name' => 'Muñeca interactiva o peluche musical', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 80.00, 'comments' => 'Para niña de 4 años.'],
            ],
            $jeferson->id => [
                ['name' => 'Zapatillas urbanas o polo de algodón', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 120.00, 'comments' => 'Talla M / calzado 41.'],
            ],
            $sandi->id => [
                ['name' => 'Cartera de hombro o bolso casual', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 110.00, 'comments' => 'Color neutro.'],
            ],
            $elizabet->id => [
                ['name' => 'Vajilla navideña o set de fuentes de cocina', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 95.00, 'comments' => 'Para hornear postres.'],
            ],
            $eduardo->id => [
                ['name' => 'Mochila urbana para laptop', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 115.00, 'comments' => 'Color negro o gris oscuro.'],
            ],
            $henndy->id => [
                ['name' => 'Polera con capucha oversize', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 90.00, 'comments' => 'Talla M o L.'],
            ],
            $davidTomas->id => [
                ['name' => 'Set de herramientas o accesorios para parrilla', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 125.00, 'comments' => 'Con estuche.'],
            ],
            $mary->id => [
                ['name' => 'Difusor de aromas ultrasónico con aceites', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 95.00, 'comments' => 'Eucalipto o vainilla.'],
            ],
            $davidJesus->id => [
                ['name' => 'Mouse gamer inalámbrico', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 105.00, 'comments' => 'Con iluminación RGB.'],
            ],
            $diegoValentin->id => [
                ['name' => 'Camiseta deportiva de fútbol', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 85.00, 'comments' => 'Talla S o M.'],
            ],
            $amelia->id => [
                ['name' => 'Plancha para cabello o secador profesional', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 130.00, 'comments' => 'De cerámica.'],
            ],
            $sharit->id => [
                ['name' => 'Organizador de maquillaje con espejo luz LED', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 95.00, 'comments' => 'Blanco o rosado.'],
            ],
            $astrid->id => [
                ['name' => 'Set de dibujo y acuarelas con libreta', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 75.00, 'comments' => 'Para arte creativo.'],
            ],
            $mey->id => [
                ['name' => 'Juego de toallas de baño premium', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 100.00, 'comments' => '100% algodón.'],
            ],
            $sebastian->id => [
                ['name' => 'Pelota de fútbol oficial Nº 5', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 85.00, 'comments' => 'Colores llamativos.'],
            ],
            $lucca->id => [
                ['name' => 'Set de autos o pistas de carreras Hot Wheels', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 80.00, 'comments' => 'Para niños de 8 años.'],
            ],
            $malena->id => [
                ['name' => 'Vestido veraniego o conjunto casual', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 110.00, 'comments' => 'Talla M, colores vivos.'],
            ],
            $jordano->id => [
                ['name' => 'Vino tinto de guarda o pisco acholado premium', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 85.00, 'comments' => 'Para el brindis de Nochebuena.'],
            ],
            $zamira->id => [
                ['name' => 'Patines o juego de pulseras creativas', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 90.00, 'comments' => 'Para niña de 9 años.'],
            ],
            $albertson->id => [
                ['name' => 'Smartwatch deportivo o reloj casual', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 140.00, 'comments' => 'Con monitor de pulso y batería duradera.'],
                ['name' => 'Café de especialidad en grano (Villa Rica o Cusco)', 'priority' => WishlistService::PRIORITY_MEDIUM, 'estimated_price' => 60.00, 'comments' => 'Tostado medio para espresso.'],
            ],
            $ceci->id => [
                ['name' => 'Lámpara de noche táctil y agenda planificadora', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 85.00, 'comments' => 'Diseño minimalista.'],
            ],
            $daniel->id => [
                ['name' => 'Set de LEGO Creator o vehículo a control remoto', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 120.00, 'comments' => 'Para niño de 10 años.'],
            ],
            $samuel->id => [
                ['name' => 'Bloques de construcción grandes o pista de trenes', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 85.00, 'comments' => 'Para niño de 6 años.'],
            ],
            $soledad->id => [
                ['name' => 'Juego de té en cerámica fina con tetera', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 105.00, 'comments' => 'Tonos pastel o floral.'],
            ],
            $mayer->id => [
                ['name' => 'Casaca cortaviento impermeable para deporte', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 120.00, 'comments' => 'Talla L, color negro o azul.'],
            ],
            $jeremy->id => [
                ['name' => 'Guantes de arquero o zapatillas para césped', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 95.00, 'comments' => 'Talla 37 / juvenil.'],
            ],
            $miniPaulina->id => [
                ['name' => 'Juguete didáctico o muñeca bebé con accesorios', 'priority' => WishlistService::PRIORITY_HIGH, 'estimated_price' => 75.00, 'comments' => 'Para niña pequeña de 4-5 años.'],
            ],
        ];

        foreach ($allMembers as $member) {
            /** @var EventParticipant $participant */
            $participant = $participantService->addParticipant(
                event: $event,
                member: $member,
                status: ParticipantService::STATUS_CONFIRMED
            );

            $accessCodeService->generateCodeForParticipant(
                participant: $participant,
                admin: $adminAlbertson,
                expiresAt: now()->addMonths(3)
            );

            foreach ($sampleWishes[$member->id] ?? [] as $wishItem) {
                $wishlistService->addItem($participant, $wishItem);
            }
        }

        // Ejecutar el sorteo inicial determinista y matemáticamente verificado
        $draw = $giftDrawService->executeDraw($event, $adminAlbertson, 20261225);

        // Mensaje secreto de demostración cariñoso
        $firstAssignment = $draw->assignments()->first();
        if ($firstAssignment !== null) {
            $secretMessageService->sendMessage(
                event: $event,
                senderMemberId: (int) $firstAssignment->giver_member_id,
                direction: SecretMessageService::DIRECTION_GIVER_TO_RECEIVER,
                messageText: '¡Hola! Soy tu Amigo Secreto de esta Navidad 🎄 Ya vi tu lista de deseos y te tengo preparado algo especial.'
            );
        }
    }
}
