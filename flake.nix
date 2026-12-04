{
  description = "Patih dev shell";
  inputs.nixpkgs.url = "github:NixOS/nixpkgs/nixpkgs-unstable";
  outputs = { self, nixpkgs }:
    let
      system = "x86_64-linux";
      pkgs = nixpkgs.legacyPackages.${system};
      # php82 is EOL in nixpkgs; CI covers the 8.2 floor.
      php = pkgs.php83;
    in {
      devShells.${system}.default = pkgs.mkShell {
        packages = [ php php.packages.composer pkgs.python3 ];
      };
    };
}
