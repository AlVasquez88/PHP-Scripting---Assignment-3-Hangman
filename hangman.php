<?php

/**
 * @author Alvin Vasquez, 000857238
 * @version 202525.00
 * @package hangman.php
 * Date: 2025-07-23
 * 
 * Statement of Authorship: I Alvin Vasquez, 000857238, certify that this material is my original work.
 * No other person's work has been used without suitable acknowledgment and I have not made my work available to anyone else.
 * 
 * Summary: This script is the classic game of Hangman where the user can correctly guess what the word is. 
 * The user will lose the game if he/she guesses seven incorrect attempts. 
 */

//sanitize all GET request for the game mode and the letters
$mode = filter_input(INPUT_GET, "mode", FILTER_SANITIZE_SPECIAL_CHARS);
$letter = filter_input(INPUT_GET, "letter", FILTER_SANITIZE_SPECIAL_CHARS);


//send the JSON header
header('content-type: application/json; charset=utf-8');
session_start();
try{
    //load the word list once
    if(!isset($_SESSION['word_list'])){
        $words = file('wordlist.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $_SESSION['word_list'] = array_values($words);
    }

    /**
     * Summary of word_selector: randomly select a word from a text file in order to start the game of Hangman.
     * @param $word_list is the list containing the session state and the word list text file.
     * @param $selected_word selects a word randomly on the word list.
     * @param $word is the word being selected for the game to begin.
     * @return string of the word for the game of hangman to begin.
     */
    function word_selector(){
        //check if the assigned word list contains the list of the text file
        $word_list = &$_SESSION['word_list'];
        if(empty($word_list)){
            //reload if exhausted
            $word_list = file('wordlist.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_LINES);
        }
        //setup the index and word for random selection
        $selected_word = array_rand($word_list);
        $word = strtoupper(trim($word_list[$selected_word]));
        array_splice($word_list, $selected_word, 1);
        return $word;
    }

    //reset the game
    if($mode === 'reset'){
        //choose a new secret word 
        $_SESSION['secret'] = word_selector();
        //reset guessed letters & strikes
        $_SESSION['guessed'] = [];
        $_SESSION['strikes'] = 0;
        $_SESSION['max_strikes'] = 7;
        //setup the full alphabet
        $_SESSION['alphabet'] = range('A', 'Z');
        //prepare the AJAX response
        $response = [
            'guesses' => '',
            'alphabet' => implode('', $_SESSION['alphabet']),
            'secret' => str_repeat('_', strlen($_SESSION['secret'])),
            'strikes' => 0,
            'status' => 'New game started.'
        ];
        //display the resetted game
        echo json_encode($response);
        exit;
    }

    //To play the game, a letter must be pressed
    if($letter && isset($_SESSION['secret'])){
        $letter = strtoupper($letter);
        //ignore the selected letter if the player already guessed or not A-Z
        if(ctype_alpha($letter) && !in_array($letter, $_SESSION['guessed'], true)){
            //record the guessed letter
            $_SESSION['guessed'][] = $letter;
            //remove the guessed letter from the alphabet
            $index_of_letter = array_search($letter, $_SESSION['alphabet'], true);
            if ($index_of_letter !== false){
                array_splice($_SESSION['alphabet'], $index_of_letter, 1);
            }
            //apply a strike if the player guessed wrong
            if (strpos($_SESSION['secret'], $letter) === false){
                $_SESSION['strikes']++;
            }
        }

        //build the masked secret word
        $masked = '';
        //make the masked word as an dash line
        foreach(str_split($_SESSION['secret']) as $char){
            $masked .= in_array($char, $_SESSION['guessed'], true) ? $char : '-';
        }

        //check the status if the player successfully guessed the word right or wrong
        if($_SESSION['strikes'] >= $_SESSION['max_strikes']){
            $status = "You lose!! The word was {$_SESSION['secret']}!";
            //reveal the full word
            $masked = $_SESSION['secret'];
        }
        elseif(strpos($masked, '-') === false){
            $status = "You won! The word is: {$_SESSION['secret']}";
        } else{
            $status = "Game in progress";
        }

        //prepare the AJAX response for the game in progress
        $response = [
            'guesses' => implode('', array_unique($_SESSION['guessed'])),
            'alphabet' => implode('', $_SESSION['alphabet']),
            'secret' => $masked,
            'strikes' => $_SESSION['strikes'],
            'status' => $status
        ];
        //send the JSON encode of the game
        echo json_encode($response);
        exit;
    }
}
catch(exception $e){
//establish an invalid call 
echo json_encode([
    'guesses' => '',
    'alphabet' => '',
    'secret' => '',
    'strikes' => 0,
    'status' => 'Invalid request.'
]) . $e->getMessage();
}


?>