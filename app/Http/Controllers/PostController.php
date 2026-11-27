<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    private $post;
    const LOCAL_STORAGE_FOLDER = 'images/';

    public function __construct(Post $post) {
        $this->post = $post;
    }

    # This will open the homepage.
    public function index()
    {
        $all_posts = $this->post->latest()->get();
        return view('posts.index')->with('all_posts', $all_posts);
    }

    # This will open the Create Post page.
    public function create()
    {
        return view('posts.create');
    }

    # This will save a post to the database.
    # The form is in posts/create.blade.php.
    public function store(Request $request)
    {
        # 1. Validate
        $request->validate([
            'title' => 'required|max:50',
            'body'  => 'required|max:1000',
            'image' => 'required|mimes:jpeg,jpg,png,gif|max:1048'
        ]);
        // mimes - multipurpose internet mail extensions

        # 2. Save to posts table
        $this->post->user_id    = Auth::user()->id;
        // Auth::user() contains the info of the logged in user.
        // id is a column in users table.
        $this->post->title      = $request->title;
        $this->post->body       = $request->body;
        $this->post->image      = $this->saveImage($request->image);
        $this->post->save();

        # 3. Back to the homepage
        return redirect()->route('index');
    }

    # This will save an image file to the local storage.
    private function saveImage($image)
    {
        // private - we will only use saveImage inside PostController
        // $image - the file from the <form>; see line 50

        // Change the name of the image to CURRENT TIME to avoid overwriting.
        $image_name = time() . "." . $image->extension();
        // Sample: $image_name = "1729854835.jpg";

        // Save the image to storage/app/public/images/
        $image->storeAs(self::LOCAL_STORAGE_FOLDER, $image_name);
        // storeAs() - save to a specified directory; default is defined in the env FILESYSTEMS_DISK

        return $image_name;
    }

    # This will open the Show Post page.
    public function show($id)
    {
        $post = $this->post->findOrFail($id);
        return view('posts.show')->with('post', $post);
    }

    # This will open the Edit Post page.
    public function edit($id)
    {
        $post = $this->post->findOrFail($id);

        // Prevent users from attempting to edit posts they do not own, 
        // which could lead to confusion or errors.
        if (Auth::user()->id != $post->user_id) {
            return redirect()->back();
        }
        
        return view('posts.edit')->with('post', $post);
    }

    # This will update a post on the db.
    # The form is in posts/edit.blade.php.
    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|max:50',
            'body'  => 'required|max:1000',
            'image' => 'mimes:jpeg,jpg,png,gif|max:1048'
        ]);

        $post           = $this->post->findOrFail($id);
        $post->title    = $request->title;
        $post->body     = $request->body;

        # If there is a new image...
        if ($request->image){
            # delete the previous image from the local storage
            $this->deleteImage($post->image);
            // Sample: $this->deleteImage('1729860228.jpg');

            # save the new image
            $post->image = $this->saveImage($request->image);
            // Sample: $post->image = '1729860271.jpg'; new image
        }

        $post->save();

        return redirect()->route('post.show', $id);
    }

    # This will delete an image file from the local storage.
    private function deleteImage($image)
    {
        $image_path = self::LOCAL_STORAGE_FOLDER . $image;
        // Sample: $image_path = 'images/1729860228.jpg';

        if (Storage::disk('public')->exists($image_path)) {
            Storage::disk('public')->delete($image_path);
        }
    }

    # This will delete a post from the db and its image from local storage.
    # The form is in posts/index.blade.php.
    public function destroy($id)
    {
        $post = $this->post->findOrFail($id);
        $this->deleteImage($post->image);
        $post->delete();

        return redirect()->back();
    }
}
