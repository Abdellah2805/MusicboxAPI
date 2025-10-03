<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Song;
use Illuminate\Http\Request;
use App\Http\Resources\Api\V1\SongResource;

/**
 * @OA\Tag(
 * name="Songs",
 * description="Endpoints pour la gestion des chansons"
 * )
 */
class SongController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/v1/songs",
     * operationId="getSongsList",
     * tags={"Songs"},
     * summary="Lister les chansons",
     * description="Retourne une liste paginée de chansons, avec option de filtre par durée minimale.",
     * @OA\Parameter(
     * name="duree",
     * in="query",
     * description="Filtrer par durée minimale (en secondes).",
     * required=false,
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function index(Request $request)
    {
        $query = Song::query();

        if ($request->has('duree')) {
            $query->where('duree', '>', $request->input('duree'));
        }

        return SongResource::collection($query->paginate(10));
    }

    /**
     * @OA\Post(
     * path="/api/v1/songs",
     * operationId="storeSong",
     * tags={"Songs"},
     * summary="Créer une nouvelle chanson",
     * description="Crée une nouvelle chanson et retourne ses données.",
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"titre", "duree", "album_id"},
     * @OA\Property(property="titre", type="string", example="Billie Jean"),
     * @OA\Property(property="duree", type="integer", example="294", description="Durée en secondes"),
     * @OA\Property(property="album_id", type="integer", example="2", description="ID de l'album existant")
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Chanson créée avec succès",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'duree' => 'required|integer',
            'album_id' => 'required|exists:albums,id',
        ]);

        $song = Song::create($validated);

        return new SongResource($song);
    }

    /**
     * @OA\Get(
     * path="/api/v1/songs/{id}",
     * operationId="getSongById",
     * tags={"Songs"},
     * summary="Afficher une chanson",
     * description="Retourne les informations d'une chanson spécifique, y compris son album et artiste.",
     * @OA\Parameter(
     * name="id",
     * description="ID de la chanson",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function show(Song $song)
    {
        // Eager loading de l'album et de l'artiste de cet album (Nested Eager Loading)
        $song->load('album.artist'); 
        return new SongResource($song);
    }

    /**
     * @OA\Put(
     * path="/api/v1/songs/{id}",
     * operationId="updateSong",
     * tags={"Songs"},
     * summary="Mettre à jour une chanson",
     * description="Met à jour une chanson existante et retourne ses nouvelles données.",
     * @OA\Parameter(
     * name="id",
     * description="ID de la chanson",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="titre", type="string", example="Beat It", nullable=true),
     * @OA\Property(property="duree", type="integer", example="258", nullable=true, description="Durée en secondes"),
     * @OA\Property(property="album_id", type="integer", example="2", nullable=true, description="ID de l'album existant")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function update(Request $request, Song $song)
    {
        $validated = $request->validate([
            'titre' => 'sometimes|required|string|max:255',
            'duree' => 'sometimes|required|integer',
            'album_id' => 'sometimes|required|exists:albums,id',
        ]);

        $song->update($validated);

        return new SongResource($song);
    }

    /**
     * @OA\Delete(
     * path="/api/v1/songs/{id}",
     * operationId="deleteSong",
     * tags={"Songs"},
     * summary="Supprimer une chanson",
     * description="Supprime une chanson de la base de données.",
     * @OA\Parameter(
     * name="id",
     * description="ID de la chanson",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=204,
     * description="Opération réussie (pas de contenu)"
     * )
     * )
     */
    public function destroy(Song $song)
    {
        $song->delete();

        return response()->noContent();
    }

    /**
     * @OA\Get(
     * path="/api/v1/songs/search",
     * operationId="searchSongs",
     * tags={"Songs"},
     * summary="Rechercher des chansons",
     * description="Recherche des chansons par titre ou par nom d'artiste. L'artiste est chargé via les relations.",
     * @OA\Parameter(
     * name="titre",
     * in="query",
     * description="Rechercher par titre de chanson.",
     * required=false,
     * @OA\Schema(type="string")
     * ),
     * @OA\Parameter(
     * name="artiste",
     * in="query",
     * description="Rechercher par nom d'artiste.",
     * required=false,
     * @OA\Schema(type="string")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function search(Request $request)
    {
        $query = Song::query();

        if ($request->has('titre')) {
            $query->where('titre', 'like', '%' . $request->input('titre') . '%');
        }

        if ($request->has('artiste')) {
            // Utilisation de whereHas pour joindre Album et Artist pour la recherche
            $query->whereHas('album.artist', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('artiste') . '%');
            });
        }

        return SongResource::collection($query->paginate(10));
    }
}